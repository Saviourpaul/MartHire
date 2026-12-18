<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationPlan;
use App\Models\Organization;
use App\Services\Billing\PlanChange;
use App\Services\Billing\PlanChangeService;
use App\Services\Billing\PlanChangeUnavailable;
use App\Services\Billing\PlanLimits;
use App\Services\Billing\PolarClient;
use App\Services\Billing\PolarRequestFailed;
use App\Support\OrganizationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * The organization's plan. Polar owns payment, invoices and cancellation. Marthire
 * starts a checkout for a first subscription, changes an existing subscription with
 * Polar's Update Subscription endpoint, and opens Polar's customer portal. The plan
 * itself only follows what Polar returns or sends by signed webhook.
 */
class OrganizationBillingController extends Controller
{
    public function __construct(
        private readonly OrganizationContext $context,
        private readonly PlanLimits $limits,
        private readonly PolarClient $polar,
        private readonly PlanChangeService $planChanges,
    ) {}

    public function show(Request $request): View
    {
        $organization = $this->organization();
        Gate::authorize('manageBilling', $organization);

        $plan = $this->limits->planFor($organization);

        return view('organisations.billing.show', [
            'organization' => $organization,
            'plan' => $plan,
            'currentInterval' => $this->planChanges->currentInterval($organization),
            'usage' => $this->limits->usage($organization),
            'overLimits' => $this->limits->overLimits($organization, $plan),
            'plans' => OrganizationPlan::cases(),
            'billingAvailable' => $this->polar->isConfigured(),
            'changeOptions' => $this->planChanges->options($organization),
            'changeUnavailable' => $plan->isPaid() ? $this->planChanges->unavailableReason($organization) : null,
            'scheduledChange' => PlanChange::scheduledFor($organization),
            'checkoutReturned' => $request->boolean('checkout'),
        ]);
    }

    public function checkout(Request $request): RedirectResponse
    {
        $organization = $this->organization();
        Gate::authorize('manageBilling', $organization);

        $data = $request->validate([
            'plan' => ['required', Rule::in([OrganizationPlan::Starter->value, OrganizationPlan::Pro->value])],
            'interval' => ['required', Rule::in(['monthly', 'yearly'])],
        ]);
        $plan = OrganizationPlan::from($data['plan']);

        if ($organization->polar_subscription_id || $this->limits->planFor($organization)->isPaid()) {
            // A second checkout would be refused by Polar (one active subscription per customer).
            // An existing subscription is changed in place instead.
            return redirect()->route('organisations.billing.change.confirm', $data);
        }

        $productId = $plan->productId($data['interval']);
        if (! $productId || ! $this->polar->isConfigured()) {
            return redirect()->route('organisations.billing.show')
                ->with('error', __('Online payment is not available yet. Contact us to upgrade.'));
        }

        try {
            $url = $this->polar->checkoutUrl(
                $organization,
                $request->user(),
                $productId,
                route('organisations.billing.show', ['checkout' => 1]),
                route('organisations.billing.show'),
            );
        } catch (Throwable $exception) {
            Log::error('Polar checkout failed.', ['organization_id' => $organization->id, 'error' => $exception->getMessage()]);

            $message = $exception instanceof PolarRequestFailed && $exception->status === 403
                ? __('Polar reports that your organization already has an active subscription. It can take a minute to appear here; refresh this page, then change plans.')
                : __('We could not start checkout. Please try again in a few minutes.');

            return redirect()->route('organisations.billing.show')->with('error', $message);
        }

        return redirect()->away($url);
    }

    /** Shows what a plan change does and costs before the customer confirms it. */
    public function confirmChange(Request $request): View|RedirectResponse
    {
        $organization = $this->organization();
        Gate::authorize('manageBilling', $organization);

        [$plan, $interval, $atRenewal] = $this->changeInput($request);

        try {
            $change = $this->planChanges->preview($organization, $plan, $interval, $atRenewal);
        } catch (PlanChangeUnavailable $exception) {
            return redirect()->route('organisations.billing.show')->with('info', $exception->getMessage());
        }

        return view('organisations.billing.change', [
            'organization' => $organization,
            'change' => $change,
            'scheduledChange' => PlanChange::scheduledFor($organization),
        ]);
    }

    public function change(Request $request): RedirectResponse
    {
        $organization = $this->organization();
        Gate::authorize('manageBilling', $organization);

        [$plan, $interval, $atRenewal] = $this->changeInput($request);

        try {
            $change = $this->planChanges->preview($organization, $plan, $interval, $atRenewal);
            $this->planChanges->apply($organization, $change);
        } catch (PlanChangeUnavailable $exception) {
            return redirect()->route('organisations.billing.show')->with('info', $exception->getMessage());
        } catch (PolarRequestFailed $exception) {
            Log::warning('Polar plan change failed.', [
                'organization_id' => $organization->id,
                'status' => $exception->status,
                'detail' => $exception->detail,
            ]);

            return redirect()->route('organisations.billing.change.confirm', ['plan' => $plan->value, 'interval' => $interval] + ($atRenewal ? ['timing' => PlanChange::RENEWAL] : []))
                ->with('error', $this->failureMessage($exception))
                ->with('payment_problem', $exception->isPaymentProblem());
        } catch (Throwable $exception) {
            Log::error('Polar plan change failed.', ['organization_id' => $organization->id, 'error' => $exception->getMessage()]);

            return redirect()->route('organisations.billing.show')
                ->with('error', __('We could not change your plan. Nothing was charged and your plan has not changed. Please try again in a few minutes.'));
        }

        return redirect()->route('organisations.billing.show')->with('success', $change->appliesNow()
            ? __('You are now on :plan.', ['plan' => $change->label()])
            : __('Your plan changes to :plan on :date. Until then nothing changes.', [
                'plan' => $change->label(),
                'date' => $change->effectiveAt?->format('j M Y') ?? __('your renewal date'),
            ]));
    }

    public function cancelChange(): RedirectResponse
    {
        $organization = $this->organization();
        Gate::authorize('manageBilling', $organization);

        try {
            $this->planChanges->cancelScheduledChange($organization);
        } catch (PlanChangeUnavailable $exception) {
            return redirect()->route('organisations.billing.show')->with('info', $exception->getMessage());
        } catch (Throwable $exception) {
            Log::error('Polar scheduled change cancel failed.', ['organization_id' => $organization->id, 'error' => $exception->getMessage()]);

            return redirect()->route('organisations.billing.show')
                ->with('error', __('We could not cancel the scheduled change. Please try again in a few minutes.'));
        }

        return redirect()->route('organisations.billing.show')
            ->with('success', __('The scheduled plan change was cancelled. You stay on your current plan.'));
    }

    public function portal(): RedirectResponse
    {
        $organization = $this->organization();
        Gate::authorize('manageBilling', $organization);

        if (! $organization->polar_customer_id || ! $this->polar->isConfigured()) {
            return redirect()->route('organisations.billing.show')
                ->with('info', __('There is no subscription to manage yet.'));
        }

        try {
            $url = $this->polar->customerPortalUrl($organization, route('organisations.billing.show'));
        } catch (Throwable $exception) {
            Log::error('Polar customer portal failed.', ['organization_id' => $organization->id, 'error' => $exception->getMessage()]);

            return redirect()->route('organisations.billing.show')
                ->with('error', __('We could not open subscription management. Please try again in a few minutes.'));
        }

        return redirect()->away($url);
    }

    /** @return array{0: OrganizationPlan, 1: string, 2: bool} */
    private function changeInput(Request $request): array
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in([OrganizationPlan::Starter->value, OrganizationPlan::Pro->value])],
            'interval' => ['required', Rule::in(['monthly', 'yearly'])],
            'timing' => ['nullable', Rule::in([PlanChange::NOW, PlanChange::RENEWAL])],
        ]);

        return [OrganizationPlan::from($data['plan']), $data['interval'], ($data['timing'] ?? null) === PlanChange::RENEWAL];
    }

    private function failureMessage(PolarRequestFailed $exception): string
    {
        return match (true) {
            $exception->isPaymentProblem() => __('Your bank declined this charge or needs you to verify it. Your plan has not changed. Update your card, or switch at renewal instead.'),
            $exception->status === 403 => __('This subscription can no longer be changed, for example because it was cancelled. Check Manage subscription.'),
            $exception->status === 409 => __('Your subscription is being updated. Please try again in a moment.'),
            default => __('Polar could not make this change. Your plan has not changed. Please try again in a few minutes.'),
        };
    }

    private function organization(): Organization
    {
        $organization = $this->context->organization();
        abort_unless($organization, 403);

        return $organization;
    }
}
