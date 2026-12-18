<x-layout title="Pricing & Features" description="Simple, transparent pricing for teams of all sizes. Choose the plan that fits your hiring needs.">

    <section class="nw-pricing-hero nw-container">
        <p class="nw-eyebrow">Pricing & Features</p>
        <h1 class="nw-heading">Simple, transparent pricing<br>for <em>every hiring team.</em></h1>
        <p class="nw-copy" style="max-width: 640px; margin-top: 24px;">All plans include unlimited job seekers, applicant tracking, and our core hiring workflow. Pay annually and save up to 21%.</p>
    </section>

    <!-- Pricing Cards -->
    <section class="nw-section nw-pricing-cards" aria-labelledby="pricing-heading">
        <div class="nw-container">
            <!-- Billing Toggle (moved from hero) -->
            <div class="nw-pricing-toggle-wrapper">
                <div class="nw-pricing-toggle" x-data="{ yearly: false }" role="group" aria-label="Billing period">
                    <span class="nw-pricing-toggle__label" :class="{ 'is-active': !yearly }" @click="yearly = false; $dispatch('pricing-toggle', { yearly: false })">
                        Monthly
                    </span>
                    <span class="nw-pricing-toggle__label is-active" :class="{ 'is-active': yearly }" @click="yearly = true; $dispatch('pricing-toggle', { yearly: true })">
                        Yearly <span class="nw-pricing-toggle__save">Save up to 21%</span>
                    </span>
                </div>
            </div>

            <div class="nw-pricing-grid" x-data="{ yearly: false }" x-init="$watch('yearly', v => $dispatch('pricing-toggle', { yearly: v }))">

                <!-- FREE PLAN -->
                <article class="nw-pricing-card" x-data="{ yearly: false }" @pricing-toggle.window="yearly = $event.detail.yearly">
                    <div class="nw-pricing-card__header">
                        <h2 class="nw-pricing-card__name">Free</h2>
                        <p class="nw-pricing-card__desc">For individuals trying out Marthire</p>
                    </div>

                    <div class="nw-pricing-card__price-block">
                        <div class="nw-pricing-card__price">
                            <span class="nw-pricing-card__currency">$</span>
                            <span class="nw-pricing-card__amount" x-text="yearly ? '0' : '0'">0</span>
                            <span class="nw-pricing-card__period">/month</span>
                        </div>
                        <p class="nw-pricing-card__yearly" x-show="yearly" x-text="'$0 / year'"></p>
                    </div>

                    <ul class="nw-pricing-card__features nw-pricing-features" aria-label="Free plan features">
                        <li><x-icon name="check" /> <strong>Active Job Posts:</strong> Up to 2</li>
                        <li><x-icon name="check" /> <strong>Applicant Cap:</strong> 25 per job/month</li>
                        <li><x-icon name="check" /> <strong>Team Interviewers:</strong> 1 (account owner only)</li>
                        <li><x-icon name="check" /> <strong>HR Notifications:</strong> Basic in-app / daily digest</li>
                        <li class="nw-pricing-features__unavailable"><x-icon name="circle-x" /> SMS Alerts & Updates</li>
                        <li class="nw-pricing-features__unavailable"><x-icon name="circle-x" /> Job Ads / Promotion</li>
                        <li class="nw-pricing-features__unavailable"><x-icon name="circle-x" /> Model Context Protocol (MCP)</li>
                    </ul>

                    <div class="nw-pricing-card__footer">
                        <a href="{{ route('organization-demo.create') }}?plan=free"
                            class="nw-button nw-button--outline nw-button--block nw-pricing-card__cta">
                            Request a demo
                        </a>
                    </div>
                </article>

                <!-- STARTER PLAN -->
                <article class="nw-pricing-card" x-data="{ yearly: false }" @pricing-toggle.window="yearly = $event.detail.yearly">
                    <div class="nw-pricing-card__header">
                        <h2 class="nw-pricing-card__name">Starter</h2>
                        <p class="nw-pricing-card__desc">For growing teams hiring regularly</p>
                    </div>

                    <div class="nw-pricing-card__price-block">
                        <div class="nw-pricing-card__price">
                            <span class="nw-pricing-card__currency">$</span>
                            <span class="nw-pricing-card__amount" x-text="yearly ? '15' : '19'">19</span>
                            <span class="nw-pricing-card__period">/month</span>
                        </div>
                        <p class="nw-pricing-card__yearly" x-show="yearly" x-text="'$180 / year (save $48)'"></p>
                    </div>

                    <ul class="nw-pricing-card__features nw-pricing-features" aria-label="Starter plan features">
                        <li><x-icon name="check" /> <strong>Active Job Posts:</strong> Up to 5</li>
                        <li><x-icon name="check" /> <strong>Applicant Cap:</strong> 250/month</li>
                        <li><x-icon name="check" /> <strong>Team Interviewers:</strong> Up to 3 team members</li>
                        <li><x-icon name="check" /> <strong>HR Notifications:</strong> Real-time email + in-app alerts</li>
                        <li><x-icon name="check" /> <strong>SMS Alerts & Updates:</strong> Limited monthly quota</li>
                        <li><x-icon name="check" /> <strong>Job Ads / Promotion:</strong> Basic boost / ad credits option</li>
                        <li><x-icon name="check" /> <strong>Model Context Protocol (MCP):</strong> Read-only basic access</li>
                    </ul>

                    <div class="nw-pricing-card__footer">
                        <a href="{{ route('organization-demo.create') }}?plan=starter"
                            class="nw-button nw-button--primary nw-button--block nw-pricing-card__cta">
                            Request a demo
                        </a>
                    </div>
                </article>

                <!-- PRO PLAN -->
                <article class="nw-pricing-card nw-pricing-card--popular" x-data="{ yearly: false }" @pricing-toggle.window="yearly = $event.detail.yearly">
                    <div class="nw-pricing-card__header">
                        <span class="nw-pricing-card__badge">Most Popular</span>
                        <h2 class="nw-pricing-card__name">Pro</h2>
                        <p class="nw-pricing-card__desc">For scaling teams with advanced needs</p>
                    </div>

                    <div class="nw-pricing-card__price-block">
                        <div class="nw-pricing-card__price">
                            <span class="nw-pricing-card__currency">$</span>
                            <span class="nw-pricing-card__amount" x-text="yearly ? '103' : '129'">129</span>
                            <span class="nw-pricing-card__period">/month</span>
                        </div>
                        <p class="nw-pricing-card__yearly" x-show="yearly" x-text="'$1,236 / year (save $312)'"></p>
                    </div>

                    <ul class="nw-pricing-card__features nw-pricing-features" aria-label="Pro plan features">
                        <li><x-icon name="check" /> <strong>Active Job Posts:</strong> Unlimited (100+)</li>
                        <li><x-icon name="check" /> <strong>Applicant Cap:</strong> Unlimited applicants</li>
                        <li><x-icon name="check" /> <strong>Team Interviewers:</strong> Unlimited + role permissions</li>
                        <li><x-icon name="check" /> <strong>HR Notifications:</strong> Multi-channel + custom routing/webhooks</li>
                        <li><x-icon name="check" /> <strong>SMS Alerts & Updates:</strong> High-volume + custom sender/templates</li>
                        <li><x-icon name="check" /> <strong>Job Ads / Promotion:</strong> Priority credits + featured spotlight</li>
                        <li><x-icon name="check" /> <strong>Model Context Protocol (MCP):</strong> Enterprise + custom scopes, governance & SLA</li>
                    </ul>

                    <div class="nw-pricing-card__footer">
                        <a href="{{ route('organization-demo.create') }}?plan=pro"
                            class="nw-button nw-button--primary nw-button--block nw-pricing-card__cta">
                            Request a demo
                        </a>
                    </div>
                </article>

            </div>
        </div>
    </section>

    <!-- Feature Comparison Accordion -->
    <section class="nw-section nw-section--soft nw-comparison" aria-labelledby="comparison-heading">
        <div class="nw-container">
            <div class="nw-section-heading">
                <div>
                    <p class="nw-eyebrow">Detailed comparison</p>
                    <h2 class="nw-heading" id="comparison-heading">Compare features<br>side by side.</h2>
                </div>
            </div>

            <div class="nw-comparison-grid">
                <!-- Category: Job Posting Limits -->
                <details class="nw-comparison-category" open>
                    <summary>
                        <x-icon name="briefcase" />
                        <span>Job Posting Limits</span>
                        <x-icon name="chevron-down" class="nw-comparison-chevron" />
                    </summary>
                    <div class="nw-comparison-table">
                        <div class="nw-comparison-row nw-comparison-row--header">
                            <div class="nw-comparison-cell">Feature</div>
                            <div class="nw-comparison-cell">Free</div>
                            <div class="nw-comparison-cell">Starter</div>
                            <div class="nw-comparison-cell">Pro</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">Active Job Posts</div>
                            <div class="nw-comparison-cell" data-plan="Free">2</div>
                            <div class="nw-comparison-cell" data-plan="Starter">5</div>
                            <div class="nw-comparison-cell" data-plan="Pro">Unlimited (100+)</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">Applicant Cap (per job/month)</div>
                            <div class="nw-comparison-cell" data-plan="Free">25</div>
                            <div class="nw-comparison-cell" data-plan="Starter">250/month</div>
                            <div class="nw-comparison-cell" data-plan="Pro">Unlimited</div>
                        </div>
                    </div>
                </details>

                <!-- Category: Team & Collaboration -->
                <details class="nw-comparison-category">
                    <summary>
                        <x-icon name="users" />
                        <span>Team & Collaboration</span>
                        <x-icon name="chevron-down" class="nw-comparison-chevron" />
                    </summary>
                    <div class="nw-comparison-table">
                        <div class="nw-comparison-row nw-comparison-row--header">
                            <div class="nw-comparison-cell">Feature</div>
                            <div class="nw-comparison-cell">Free</div>
                            <div class="nw-comparison-cell">Starter</div>
                            <div class="nw-comparison-cell">Pro</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">Team Interviewers</div>
                            <div class="nw-comparison-cell" data-plan="Free">1 (owner only)</div>
                            <div class="nw-comparison-cell" data-plan="Starter">Up to 3</div>
                            <div class="nw-comparison-cell" data-plan="Pro">Unlimited + role permissions</div>
                        </div>
                    </div>
                </details>

                <!-- Category: Notifications & Alerts -->
                <details class="nw-comparison-category">
                    <summary>
                        <x-icon name="bell" />
                        <span>Notifications & Alerts</span>
                        <x-icon name="chevron-down" class="nw-comparison-chevron" />
                    </summary>
                    <div class="nw-comparison-table">
                        <div class="nw-comparison-row nw-comparison-row--header">
                            <div class="nw-comparison-cell">Feature</div>
                            <div class="nw-comparison-cell">Free</div>
                            <div class="nw-comparison-cell">Starter</div>
                            <div class="nw-comparison-cell">Pro</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">HR Notifications</div>
                            <div class="nw-comparison-cell" data-plan="Free">Basic in-app / daily digest</div>
                            <div class="nw-comparison-cell" data-plan="Starter">Real-time email + in-app</div>
                            <div class="nw-comparison-cell" data-plan="Pro">Multi-channel + custom routing/webhooks</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">SMS Alerts & Updates</div>
                            <div class="nw-comparison-cell nw-comparison-cell--na" data-plan="Free">Not included</div>
                            <div class="nw-comparison-cell" data-plan="Starter">Limited monthly quota</div>
                            <div class="nw-comparison-cell" data-plan="Pro">High-volume + custom sender/templates</div>
                        </div>
                    </div>
                </details>

                <!-- Category: Job Promotion -->
                <details class="nw-comparison-category">
                    <summary>
                        <x-icon name="megaphone" />
                        <span>Job Promotion</span>
                        <x-icon name="chevron-down" class="nw-comparison-chevron" />
                    </summary>
                    <div class="nw-comparison-table">
                        <div class="nw-comparison-row nw-comparison-row--header">
                            <div class="nw-comparison-cell">Feature</div>
                            <div class="nw-comparison-cell">Free</div>
                            <div class="nw-comparison-cell">Starter</div>
                            <div class="nw-comparison-cell">Pro</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">Job Ads / Promotion</div>
                            <div class="nw-comparison-cell nw-comparison-cell--na" data-plan="Free">Not included</div>
                            <div class="nw-comparison-cell" data-plan="Starter">Basic boost / ad credits</div>
                            <div class="nw-comparison-cell">Priority credits + featured spotlight</div>
                        </div>
                    </div>
                </details>

                <!-- Category: AI & Integrations -->
                <details class="nw-comparison-category">
                    <summary>
                        <x-icon name="code" />
                        <span>AI & Integrations</span>
                        <x-icon name="chevron-down" class="nw-comparison-chevron" />
                    </summary>
                    <div class="nw-comparison-table">
                        <div class="nw-comparison-row nw-comparison-row--header">
                            <div class="nw-comparison-cell">Feature</div>
                            <div class="nw-comparison-cell">Free</div>
                            <div class="nw-comparison-cell">Starter</div>
                            <div class="nw-comparison-cell">Pro</div>
                        </div>
                        <div class="nw-comparison-row">
                            <div class="nw-comparison-cell nw-comparison-cell--feature">Model Context Protocol (MCP)</div>
                            <div class="nw-comparison-cell nw-comparison-cell--na" data-plan="Free">Not included</div>
                            <div class="nw-comparison-cell" data-plan="Starter">Read-only basic access</div>
                            <div class="nw-comparison-cell" data-plan="Pro">Enterprise + custom scopes, governance & SLA</div>
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="nw-section nw-faq-section" aria-labelledby="faq-heading">
        <div class="nw-container">
            <div class="nw-section-heading">
                <div>
                    <p class="nw-eyebrow">Common questions</p>
                    <h2 class="nw-heading" id="faq-heading">Everything you need to<br>know about pricing.</h2>
                </div>
            </div>

            <div class="nw-faq-grid">
                <details class="nw-faq-item">
                    <summary>Can I switch plans later? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>Yes, you can upgrade or downgrade at any time. Upgrades take effect immediately, and downgrades apply at the start of your next billing cycle.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>What payment methods do you accept? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>We accept major credit and debit cards (Visa, Mastercard, American Express), billed monthly or yearly. Payments are processed securely by our payment partner, Polar, which also handles invoices and sales tax.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>Is there a free trial for paid plans? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>The Free plan is available indefinitely — no trial needed. For Starter and Pro, you can start on Free and upgrade when you're ready. No credit card required to sign up.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>What happens when I hit my plan limits? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>We'll notify you when you're approaching limits. You can upgrade your plan or wait until the next billing cycle for limits to reset. Your existing jobs and applicants remain accessible.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>Do you offer discounts for nonprofits or educational institutions? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>Yes! We offer special pricing for qualified nonprofits and educational organizations. Contact our team to learn more and apply for a discount.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>What's included in "Model Context Protocol (MCP)" access? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>MCP allows AI assistants to securely access your hiring data. Starter gets read-only access for basic queries. Pro gets full enterprise access with custom scopes, team governance, and SLA-backed reliability.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>How does the yearly billing discount work? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>Pay annually and save 20–21% compared to monthly billing. The discount is applied automatically when you choose yearly. You can switch to yearly at any time from your billing settings.</p>
                </details>

                <details class="nw-faq-item">
                    <summary>Can I cancel my subscription anytime? <x-icon name="chevron-down" class="nw-faq-chevron" /></summary>
                    <p>Absolutely. Cancel anytime from your account settings. You'll retain access until the end of your current billing period. No questions asked.</p>
                </details>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="nw-cta" aria-labelledby="cta-heading">
        <div class="nw-container nw-cta__inner">
            <div>
                <p class="nw-eyebrow">Ready to hire better?</p>
                <h2 class="nw-heading" id="cta-heading">Start free.<br>Upgrade when you're ready.</h2>
            </div>
            <a href="{{ route('organization-demo.create') }}" class="nw-button nw-button--light">Request a demo <x-icon name="arrow-up-right" /></a>
        </div>
    </section>

</x-layout>


@push('scripts')
<script>
// Sync pricing toggle across all cards
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.nw-pricing-toggle');
    if (!toggle) return;

    let yearly = false;

    toggle.addEventListener('click', (e) => {
        const label = e.target.closest('.nw-pricing-toggle__label');
        if (!label) return;

        yearly = label.textContent.includes('Yearly');
        document.dispatchEvent(new CustomEvent('pricing-toggle', { detail: { yearly } }));
    });

    // Also listen for Alpine.js dispatches
    document.addEventListener('pricing-toggle', (e) => {
        yearly = e.detail.yearly;
        document.querySelectorAll('[x-data*="yearly"]').forEach(el => {
            if (el.__x) {
                el.__x.yearly = yearly;
            }
        });
    });
});
</script>
@endpush