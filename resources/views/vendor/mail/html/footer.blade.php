<tr>
    <td>
        <table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
            <tr>
                <td class="content-cell" align="center">
                    {{-- Social Media Links --}}
                    @if (config('mail.footer'))
                        <div class="social-links" role="list" aria-label="Social media links">
                            @if (config('mail.footer.linkedin_url'))
                                <a href="{{ config('mail.footer.linkedin_url') }}" role="listitem" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer" style="text-decoration: none;">
                                    <img src="https://cdn.jsdelivr.net/npm/simple-icons@v9/icons/linkedin.svg" alt="LinkedIn" width="24" height="24" style="display: block; width: 24px; height: 24px;" />
                                </a>
                            @endif
                            @if (config('mail.footer.twitter_url'))
                                <a href="{{ config('mail.footer.twitter_url') }}" role="listitem" aria-label="X (Twitter)" target="_blank" rel="noopener noreferrer" style="text-decoration: none;">
                                    <img src="https://cdn.jsdelivr.net/npm/simple-icons@v9/icons/x.svg" alt="X (Twitter)" width="24" height="24" style="display: block; width: 24px; height: 24px;" />
                                </a>
                            @endif
                            @if (config('mail.footer.github_url'))
                                <a href="{{ config('mail.footer.github_url') }}" role="listitem" aria-label="GitHub" target="_blank" rel="noopener noreferrer" style="text-decoration: none;">
                                    <img src="https://cdn.jsdelivr.net/npm/simple-icons@v9/icons/github.svg" alt="GitHub" width="24" height="24" style="display: block; width: 24px; height: 24px;" />
                                </a>
                            @endif
                        </div>

                        <div class="divider"></div>

                        <p>{{ config('app.name') }} &copy; {{ date('Y') }}</p>

                        @if (config('mail.footer.privacy_url') || config('mail.footer.terms_url'))
                            <p>
                                @if (config('mail.footer.privacy_url'))
                                    <a href="{{ config('mail.footer.privacy_url') }}">Privacy Policy</a>
                                @endif
                                @if (config('mail.footer.privacy_url') && config('mail.footer.terms_url'))
                                    &nbsp;|&nbsp;
                                @endif
                                @if (config('mail.footer.terms_url'))
                                    <a href="{{ config('mail.footer.terms_url') }}">Terms of Service</a>
                                @endif
                            </p>
                        @endif

                        @if (config('mail.footer.unsubscribe_url'))
                            <p><a href="{{ config('mail.footer.unsubscribe_url') }}">Unsubscribe</a></p>
                        @endif

                        @if (config('mail.footer.support_url'))
                            <p><a href="{{ config('mail.footer.support_url') }}">Contact Support</a></p>
                        @endif
                    @endif
                </td>
            </tr>
        </table>
    </td>
</tr>