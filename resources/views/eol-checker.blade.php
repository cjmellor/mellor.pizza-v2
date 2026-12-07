@use(App\Eol\Assessment)
@use(App\Eol\Cycle)
@use(App\Eol\Status)
@use(App\Eol\Summary)
@use(App\Seo\Seo)
@use(Carbon\CarbonImmutable)

@php
    $summary = new Summary($data, $today);
    $faqs = $summary->faqs();
    $updated = CarbonImmutable::parse(Seo::lastModified('eol-checker'));
    $pageUrl = Seo::url(route('eol-checker', absolute: false));
    $breadcrumbs = ['homepage' => 'Home', 'eol-checker' => 'PHP end of life checker'];
    $pasted = request()->isMethod('POST');
    $findings = $advisories['findings'] ?? [];
    $needsHelp = $assessment->hasResult() && $assessment->needsHelp($findings !== []);
    $article = App\Articles\Article::find('php-8-2-end-of-life-laravel');
    $supportedPhp = $summary->supported('php');
    $supportedLaravel = $summary->supported('laravel');
    $helpSubjects = array_map(fn (Cycle $cycle): string => $cycle->name(), array_filter([$assessment->php, $assessment->laravel], fn (?Cycle $cycle): bool => $cycle !== null && ($cycle->status($today) === Status::EndOfLife || ($cycle->status($today) === Status::SecurityOnly && $cycle->daysToSecurityEnd($today) < 90))));
@endphp

@push('stylesheets')
    <style>
        html:has(#checker) {
            scroll-behavior: auto;
        }
    </style>
@endpush

<x-layout.main
    :schema="[
        Seo::webPage('WebPage', 'eol-checker'),
        [
            '@type' => 'WebApplication',
            '@id' => $pageUrl . '#app',
            'name' => 'PHP end of life checker',
            'url' => $pageUrl,
            'description' => Seo::page('eol-checker')['description'],
            'applicationCategory' => 'DeveloperApplication',
            'operatingSystem' => 'Any',
            'isAccessibleForFree' => true,
            'inLanguage' => 'en-GB',
            'author' => ['@id' => Seo::url() . '#person'],
            'publisher' => ['@id' => Seo::url() . '#organization'],
            'dateModified' => $updated->toDateString(),
        ],
        Seo::breadcrumbs($breadcrumbs),
        Seo::faqPage($faqs),
    ]"
>
    <main>
        <x-page-head
            title="PHP end of life checker"
            label="Free tool"
            :$breadcrumbs
        >
            <flux:text class="text-brand-ink -mt-3 text-xl font-bold lg:-mt-5">For PHP and Laravel versions</flux:text>
            <flux:text
                class="lede max-sm:text-base/7"
                id="answer"
            >
                {{ $summary->answer() }}
            </flux:text>
        </x-page-head>

        <section
            class="relative flex flex-col gap-6 px-6 pt-2 pb-10 sm:px-10 sm:pt-4 sm:pb-12 lg:px-14"
            id="checker"
            aria-labelledby="checker-heading"
        >
            <h2
                class="sr-only"
                id="checker-heading"
            >
                Check your versions
            </h2>

            <div class="panel">
                <div class="panel-body flex flex-col gap-6 px-5 py-6 sm:px-6">
                    <form
                        class="flex flex-col gap-4"
                        aria-labelledby="versions-heading"
                        method="GET"
                        action="{{ route('eol-checker') }}#result"
                    >
                        <flux:heading
                            class="text-ink screen:font-bold"
                            id="versions-heading"
                            level="3"
                            size="lg"
                        >
                            Pick your versions
                        </flux:heading>

                        <div class="grid items-end gap-4 sm:grid-cols-[1fr_1fr_auto]">
                            <flux:select
                                name="php"
                                label="PHP version"
                            >
                                <flux:select.option value="">Not sure, skip</flux:select.option>
                                @foreach ($data->php as $cycle)
                                    <flux:select.option
                                        :value="$cycle->version"
                                        :selected="$assessment->php === $cycle"
                                    >
                                        PHP {{ $cycle->version }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>

                            <flux:select
                                name="laravel"
                                label="Laravel version"
                            >
                                <flux:select.option value="">Not sure or not using Laravel</flux:select.option>
                                @foreach ($data->laravel as $cycle)
                                    <flux:select.option
                                        :value="$cycle->version"
                                        :selected="$assessment->laravel === $cycle"
                                    >
                                        Laravel {{ $cycle->version }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>

                            <flux:button
                                type="submit"
                                variant="primary"
                            >
                                Check versions
                            </flux:button>
                        </div>
                    </form>

                    <details
                        class="group border-line border-t pt-5"
                        @if ($pasted) open @endif
                    >
                        <summary
                            class="text-ink hover:text-brand-ink focus-visible:outline-brand flex cursor-pointer list-none items-center gap-2 rounded-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 [&::-webkit-details-marker]:hidden"
                        >
                            <flux:icon.chevron-right
                                class="size-4 transition-transform duration-150 group-open:rotate-90 motion-reduce:transition-none"
                                variant="micro"
                            />
                            Or paste your composer.lock or composer.json
                        </summary>

                        <form
                            class="mt-4 flex flex-col gap-4"
                            aria-label="Check a composer file"
                            method="POST"
                            action="{{ route('eol-checker.check') }}#result"
                            x-data
                        >
                            @csrf
                            <flux:textarea
                                class="font-roboto-mono text-xs!"
                                name="composer"
                                label="composer.lock or composer.json"
                                description="Paste the whole file. A composer.lock also gets a check for known security advisories."
                                rows="8"
                                spellcheck="false"
                                autocomplete="off"
                                x-ref="composer"
                            />

                            <div
                                class="flex flex-col gap-2"
                                x-cloak
                            >
                                <label
                                    class="text-ink text-sm font-medium"
                                    for="composer-file"
                                >
                                    Or choose the file
                                </label>
                                <input
                                    class="text-body file:border-line file:text-ink file:bg-panel text-sm file:me-3 file:rounded-md file:border file:px-3 file:py-1.5 file:text-sm"
                                    id="composer-file"
                                    type="file"
                                    accept=".lock,.json,application/json"
                                    x-on:change="$event.target.files[0]?.text().then((text) => ($refs.composer.value = text))"
                                />
                            </div>

                            <flux:text class="text-body text-sm">
                                I don't store what you paste. It's processed and thrown away. Only package names go to Packagist to look up
                                advisories.
                            </flux:text>

                            <div>
                                <flux:button
                                    type="submit"
                                    variant="primary"
                                >
                                    Check file
                                </flux:button>
                            </div>
                        </form>
                    </details>

                    <details class="group border-line border-t pt-5">
                        <summary
                            class="text-ink hover:text-brand-ink focus-visible:outline-brand flex cursor-pointer list-none items-center gap-2 rounded-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 [&::-webkit-details-marker]:hidden"
                        >
                            <flux:icon.chevron-right
                                class="size-4 transition-transform duration-150 group-open:rotate-90 motion-reduce:transition-none"
                                variant="micro"
                            />
                            How do I find my versions?
                        </summary>
                        <div class="text-body mt-4 space-y-3 text-sm/7">
                            <p>Run these on the server or in the project folder:</p>
                            <pre
                                class="bg-panel border-line font-roboto-mono text-ink overflow-x-auto rounded-lg border p-4 text-xs/relaxed"
                            ><code>php -v
php artisan --version
composer show laravel/framework</code></pre>
                            <p>
                                Run
                                <code class="font-roboto-mono">php -v</code>
                                on the server itself. The PHP on your own machine, or in a composer file, can differ from what the server
                                runs.
                            </p>
                        </div>
                    </details>
                </div>
            </div>

            <flux:text class="font-roboto-mono text-muted text-xs/relaxed tracking-[0.02em]">
                Data checked on {{ Cycle::date($data->checkedAt) }}. Dates from php.net, Laravel's docs and endoflife.date.
                @if ($data->fromSnapshot)
                    <span class="text-ink block">
                        Using saved data from {{ Cycle::date($data->checkedAt) }}, because the live sources couldn't be reached.
                    </span>
                @endif
            </flux:text>

            @if ($assessment->errors !== [] || $assessment->hasResult())
                <div
                    class="flex scroll-mt-32 flex-col gap-6 focus:outline-none"
                    id="result"
                    tabindex="-1"
                >
                    <flux:heading
                        class="text-ink screen:font-bold text-2xl"
                        level="2"
                        size="xl"
                    >
                        Your result
                    </flux:heading>

                    @foreach ($assessment->errors as $error)
                        <div
                            class="flex gap-3 rounded-lg border border-red-700/30 bg-red-50 p-4 text-sm/6 text-red-900 dark:border-red-300/30 dark:bg-red-400/10 dark:text-red-100"
                        >
                            <flux:icon.exclamation-circle
                                class="mt-0.5 size-4 flex-none"
                                variant="micro"
                            />
                            <p>{{ $error }}</p>
                        </div>
                    @endforeach

                    @if ($warning = $assessment->compatibilityWarning())
                        <div
                            class="flex gap-3 rounded-lg border border-amber-700/30 bg-amber-50 p-4 text-sm/6 text-amber-950 dark:border-amber-300/30 dark:bg-amber-400/10 dark:text-amber-100"
                        >
                            <flux:icon.exclamation-triangle
                                class="mt-0.5 size-4 flex-none"
                                variant="micro"
                            />
                            <p>
                                <strong>These versions don't match.</strong>
                                {{ $warning }}
                            </p>
                        </div>
                    @endif

                    @if ($assessment->hasResult())
                        <div class="grid gap-4 md:grid-cols-2">
                            @foreach (array_filter([$assessment->php, $assessment->laravel]) as $cycle)
                                @php($status = $cycle->status($today))
                                <x-card :heading="$cycle->name()">
                                    <div class="flex flex-col gap-4">
                                        <x-status-badge
                                            class="self-start"
                                            :$status
                                        />
                                        <p class="text-ink text-base/7 font-semibold">{{ $assessment->verdict($cycle) }}</p>
                                        <p class="text-ink">{{ $cycle->daysText($today) }}.</p>
                                        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1">
                                            <dt>{{ $cycle->product === 'php' ? 'Active support ends' : 'Bug fixes end' }}</dt>
                                            <dd class="text-ink">{{ $cycle->activeEndText() }}</dd>
                                            <dt>Security support ends</dt>
                                            <dd class="text-ink">{{ Cycle::date($cycle->securityEnd) }}</dd>
                                            @if ($cycle->phpRange())
                                                <dt>Supported PHP</dt>
                                                <dd class="text-ink">{{ $cycle->phpRange() }}</dd>
                                            @endif

                                            @if ($cycle->latest)
                                                <dt>Latest release</dt>
                                                <dd class="text-ink">{{ $cycle->latest }}</dd>
                                            @endif
                                        </dl>
                                        <div
                                            class="rounded-lg bg-white p-4 shadow-xs ring-1 ring-zinc-900/8 dark:bg-white/4 dark:shadow-none dark:ring-white/10"
                                        >
                                            <p class="eyebrow mb-1">Recommended</p>
                                            <p class="text-ink">
                                                {{ $cycle->product === 'php' ? $assessment->phpRecommendation() : $assessment->laravelRecommendation() }}
                                            </p>
                                            @if ($cycle->product === 'laravel' && $assessment->php === null)
                                                <p class="eyebrow mt-4 mb-1">PHP to run it on</p>
                                                <p class="text-ink">{{ $assessment->phpRecommendation() }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </x-card>
                            @endforeach
                        </div>
                    @endif

                    @if ($assessment->notes !== [])
                        <x-card :heading="'What your ' . $scan?->fileName() . ' says'">
                            <ul class="list-bullets">
                                @foreach ($assessment->notes as $note)
                                    <li>{{ $note }}</li>
                                @endforeach
                            </ul>
                        </x-card>
                    @endif

                    @if ($advisories)
                        <x-card heading="Known security advisories">
                            <div class="flex flex-col gap-4">
                                @if (! $advisories['available'])
                                    <p class="text-ink">
                                        The advisory check is unavailable because Packagist couldn't be reached. The PHP and Laravel result
                                        above is still accurate. Try again in a minute.
                                    </p>
                                @elseif ($findings === [])
                                    <p class="text-ink">
                                        No known advisories for these {{ number_format($advisories['checked']) }} packages (checked
                                        {{ Cycle::date($advisories['checked_at']) }}).
                                    </p>
                                    <p>That covers published advisories on Packagist only. It doesn't mean the app is secure.</p>
                                @else
                                    <p class="text-ink">
                                        {{ count($findings) === 1 ? '1 advisory affects' : count($findings) . ' advisories affect' }} the
                                        versions in your lock file, out of {{ number_format($advisories['checked']) }} packages checked on
                                        {{ Cycle::date($advisories['checked_at']) }}. Most severe first.
                                    </p>
                                    <div
                                        class="border-line overflow-x-auto rounded-lg border focus-visible:outline-2 focus-visible:outline-offset-2"
                                        role="region"
                                        aria-labelledby="advisories-caption"
                                        tabindex="0"
                                    >
                                        <table class="w-full text-left text-sm/6">
                                            <caption
                                                class="sr-only"
                                                id="advisories-caption"
                                            >
                                                Security advisories that affect your installed packages
                                            </caption>
                                            <thead class="text-ink">
                                                <tr class="*:border-line *:border-b *:px-3 *:py-2 *:font-semibold *:whitespace-nowrap">
                                                    <th scope="col">Package</th>
                                                    <th scope="col">Installed</th>
                                                    <th scope="col">Advisory</th>
                                                    <th scope="col">CVE</th>
                                                    <th scope="col">Severity</th>
                                                    <th scope="col">Fixed in</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($findings as $finding)
                                                    <tr class="*:border-line align-top *:border-b *:px-3 *:py-2 last:*:border-b-0">
                                                        <th
                                                            class="text-ink font-roboto-mono min-w-44 text-xs font-normal [overflow-wrap:anywhere]"
                                                            scope="row"
                                                        >
                                                            {{ $finding['name'] }}
                                                            @if ($finding['dev'])
                                                                <span class="text-muted block">dev only</span>
                                                            @endif
                                                        </th>
                                                        <td class="font-roboto-mono text-xs whitespace-nowrap">
                                                            {{ $finding['version'] }}
                                                        </td>
                                                        <td class="min-w-60">
                                                            @if ($finding['link'])
                                                                <flux:link
                                                                    href="{{ $finding['link'] }}"
                                                                    rel="noopener noreferrer nofollow"
                                                                    target="_blank"
                                                                >
                                                                    {{ $finding['title'] }}
                                                                </flux:link>
                                                            @else
                                                                {{ $finding['title'] }}
                                                            @endif
                                                        </td>
                                                        <td class="font-roboto-mono text-xs whitespace-nowrap">
                                                            {{ $finding['cve'] ?? 'None' }}
                                                        </td>
                                                        <td class="whitespace-nowrap capitalize">
                                                            {{ $finding['severity'] ?? 'Not given' }}
                                                        </td>
                                                        <td class="font-roboto-mono text-xs whitespace-nowrap">
                                                            {{ $finding['fixed_in'] ?? 'Not listed' }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <p>
                                        This list covers published advisories on Packagist only. Fixing them doesn't mean the app is secure.
                                    </p>
                                @endif

                                @if ($advisories['skipped'] !== [])
                                    <p>
                                        {{ count($advisories['skipped']) === 1 ? '1 package uses' : count($advisories['skipped']) . ' packages use' }}
                                        a development branch, so it wasn't checked: {{ implode(', ', $advisories['skipped']) }}.
                                    </p>
                                @endif

                                @if ($scan && $scan->packages !== [])
                                    <details class="group">
                                        <summary
                                            class="text-ink hover:text-brand-ink focus-visible:outline-brand flex cursor-pointer list-none items-center gap-2 rounded-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 [&::-webkit-details-marker]:hidden"
                                        >
                                            <flux:icon.chevron-right
                                                class="size-4 transition-transform duration-150 group-open:rotate-90 motion-reduce:transition-none"
                                                variant="micro"
                                            />
                                            All {{ number_format(count($scan->packages)) }} packages in the file
                                        </summary>
                                        <ul class="font-roboto-mono mt-3 columns-1 gap-8 text-xs/6 sm:columns-2">
                                            @foreach ($scan->packages as $package)
                                                <li class="break-all">
                                                    {{ $package['name'] }} {{ $package['version'] }}{{ $package['dev'] ? ' (dev)' : '' }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </div>
                        </x-card>
                    @endif

                    @if ($needsHelp)
                        <div
                            class="border-brand/40 bg-brand/6 flex flex-col gap-3 rounded-xl border p-5 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
                        >
                            <div class="space-y-1">
                                <p class="text-ink font-semibold">
                                    @if ($helpSubjects !== [])
                                        Need a hand moving off {{ implode(' and ', $helpSubjects) }}?
                                    @else
                                        Need a hand with this upgrade?
                                    @endif
                                </p>
                                <p class="text-body text-sm/6">I do upgrades, app rescue and security reviews for PHP and Laravel apps.</p>
                            </div>
                            <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                <flux:link
                                    href="{{ route('app-security-review') }}#php-patch-check"
                                    wire:navigate.hover
                                >
                                    PHP patch and upgrade check
                                </flux:link>
                                <flux:link
                                    href="{{ route('services.app-rescue') }}"
                                    wire:navigate.hover
                                >
                                    App rescue
                                </flux:link>
                                <flux:link
                                    href="{{ route('contact') }}"
                                    wire:navigate.hover
                                >
                                    Get in touch
                                </flux:link>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <x-rule />
        </section>

        <x-section
            title="Key takeaways"
            label="01"
        >
            <x-card>
                <ul
                    class="list-bullets text-[15px]/[1.7]"
                    id="takeaways"
                >
                    @foreach ($summary->takeaways() as $takeaway)
                        <li>{{ $takeaway }}</li>
                    @endforeach
                </ul>
            </x-card>
        </x-section>

        <x-section
            title="Which PHP versions are still supported?"
            label="02"
        >
            <flux:text class="copy">
                @if ($supportedPhp !== [])
                    PHP {{ Summary::versions($supportedPhp) }} still get security fixes as of {{ Cycle::date($today) }}.
                    @if ($active = $summary->withStatus('php', Status::Active))
                        PHP {{ Summary::versions($active) }} also get bug fixes.
                    @endif
                @else
                    No PHP version gets security fixes as of {{ Cycle::date($today) }}.
                @endif
                The PHP project gives each version 2 years of active support, then 2 more years of security fixes only.
            </flux:text>
        </x-section>

        <x-section
            title="Which Laravel versions are still supported?"
            label="03"
        >
            <flux:text class="copy">
                @if ($supportedLaravel !== [])
                    Laravel {{ Summary::versions($supportedLaravel) }} still get security fixes as of {{ Cycle::date($today) }}.
                @else
                    No Laravel version gets security fixes as of {{ Cycle::date($today) }}.
                @endif
                Laravel gives each major version 18 months of bug fixes and 2 years of security fixes.
            </flux:text>
        </x-section>

        <x-section
            title="What does security fixes only mean?"
            label="04"
        >
            <flux:text class="copy">
                A version on security fixes only gets patches for security problems and nothing else. Ordinary bugs stay unfixed, and once
                the security end date passes, the version gets no fixes at all and is end of life.
            </flux:text>
        </x-section>

        <x-section
            title="Which PHP version should I use with my Laravel version?"
            label="05"
        >
            <flux:text class="copy">
                Use the newest PHP version that has active support and that your Laravel version lists as supported. Laravel lists a PHP
                range for each version, and a PHP release outside that range isn't supported, even if it's newer.
            </flux:text>
            <x-card>
                <ul class="list-bullets text-[15px]/[1.7]">
                    @foreach ($supportedLaravel as $cycle)
                        @php($target = (new Assessment($data, $today, laravel: $cycle))->phpTarget())
                        <li>
                            <strong>{{ $cycle->name() }}</strong>
                            supports PHP {{ $cycle->phpRange() }}.
                            @if ($target)
                                Use {{ $target->name() }}.
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </x-section>

        <x-section
            title="What happens if I keep running an end-of-life version?"
            label="06"
        >
            <flux:text class="copy">
                The app keeps working, but new security problems in PHP or Laravel don't get fixed for your version. Over time packages also
                drop support for it, so each upgrade you put off gets bigger.
            </flux:text>
        </x-section>

        <x-section
            id="dates"
            title="PHP and Laravel support dates"
            label="07"
        >
            <x-slot:aside>
                <flux:text class="copy">Status is worked out from today's date, {{ Cycle::date($today) }}. Newest first.</flux:text>
            </x-slot>

            @foreach (['php' => $data->php, 'laravel' => $data->laravel] as $product => $cycles)
                <div
                    class="border-line overflow-x-auto rounded-lg border focus-visible:outline-2 focus-visible:outline-offset-2"
                    role="region"
                    aria-labelledby="{{ $product }}-dates-caption"
                    tabindex="0"
                >
                    <table class="w-full text-left text-sm/6">
                        <caption
                            class="text-ink border-line border-b px-3 py-2 text-left font-semibold"
                            id="{{ $product }}-dates-caption"
                        >
                            {{ $product === 'php' ? 'PHP versions' : 'Laravel versions' }}
                        </caption>
                        <thead class="text-ink">
                            <tr class="*:border-line *:border-b *:px-3 *:py-2 *:font-semibold *:whitespace-nowrap">
                                <th scope="col">Version</th>
                                <th scope="col">Released</th>
                                <th scope="col">{{ $product === 'php' ? 'Active support ends' : 'Bug fixes end' }}</th>
                                <th scope="col">Security support ends</th>
                                <th scope="col">Status today</th>
                                @if ($product === 'laravel')
                                    <th scope="col">Supported PHP</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="text-body">
                            @foreach ($cycles as $cycle)
                                <tr class="*:border-line *:border-b *:px-3 *:py-2 *:whitespace-nowrap last:*:border-b-0">
                                    <th
                                        class="text-ink font-semibold"
                                        scope="row"
                                    >
                                        {{ $cycle->name() }}
                                    </th>
                                    <td>{{ Cycle::date($cycle->releaseDate) }}</td>
                                    <td>{{ $cycle->activeEndText() }}</td>
                                    <td>{{ Cycle::date($cycle->securityEnd) }}</td>
                                    <td><x-status-badge :status="$cycle->status($today)" /></td>
                                    @if ($product === 'laravel')
                                        <td>{{ $cycle->phpRange() ?? 'Not listed' }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </x-section>

        <x-section
            id="method"
            title="How this checker works and what it can't tell you"
            label="08"
        >
            <div class="space-y-4">
                <flux:text class="copy">
                    The checker compares your versions with published support dates and today's date. It doesn't look at your server or your
                    code.
                </flux:text>
                <x-card>
                    <ul class="list-bullets text-[15px]/[1.7]">
                        <li>
                            <strong>Where the dates come from.</strong>
                            PHP dates come from php.net. Laravel dates and PHP ranges come from Laravel's release notes. endoflife.date
                            fills in release numbers. Where they disagree, php.net and Laravel's docs win. The data is refreshed every day
                            and was last checked on {{ Cycle::date($data->checkedAt) }}.
                        </li>
                        <li>
                            <strong>How status is worked out.</strong>
                            A version is actively supported until its active support ends, gets security fixes only until its security
                            support ends, and is end of life after that. Laravel gives some future dates as a quarter, such as Q3 2027, and
                            the checker shows them that way.
                        </li>
                        <li>
                            <strong>How advisories are matched.</strong>
                            For a composer.lock, the package names go to Packagist's security advisories API. Each advisory lists the
                            versions it affects, and the checker only shows advisories that cover the version in your lock file.
                        </li>
                    </ul>
                </x-card>
                <flux:heading
                    class="text-ink screen:font-bold"
                    level="3"
                    size="lg"
                >
                    What it can't tell you
                </flux:heading>
                <x-card>
                    <ul class="list-bullets text-[15px]/[1.7]">
                        <li>
                            Linux distributions such as Debian, Ubuntu and Red Hat can backport security fixes into an older PHP version, so
                            end of life upstream doesn't always mean unpatched on your server. Check with your host or distribution, and
                            don't treat this checker as proof either way.
                        </li>
                        <li>A composer.lock shows what Composer installed, not the PHP your server runs.</li>
                        <li>
                            The advisory check covers known, published advisories for packages on Packagist. No advisories found doesn't
                            mean the app is secure. This isn't a security audit.
                        </li>
                        <li>Support dates can change. The page says when it last checked them.</li>
                    </ul>
                </x-card>
            </div>
        </x-section>

        <x-faq
            :items="$faqs"
            label="09"
        />

        <x-section
            title="About this page"
            label="10"
        >
            <div class="space-y-4">
                <flux:text class="copy">
                    Built and maintained by
                    <flux:link
                        href="{{ route('cv') }}"
                        wire:navigate.hover
                    >
                        Chris Mellor
                    </flux:link>
                    .
                </flux:text>
                <dl class="font-roboto-mono text-body grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-xs/6 tracking-[0.02em]">
                    <dt>Updated</dt>
                    <dd class="text-ink"><time datetime="{{ $updated->toDateString() }}">{{ Cycle::date($updated) }}</time></dd>
                    <dt>Data checked</dt>
                    <dd class="text-ink">
                        <time datetime="{{ $data->checkedAt->toDateString() }}">{{ Cycle::date($data->checkedAt) }}</time>
                    </dd>
                </dl>
                <x-card heading="Sources">
                    <ul class="list-bullets text-[15px]/[1.7]">
                        <li><flux:link href="https://www.php.net/supported-versions.php">PHP supported versions on php.net</flux:link></li>
                        <li><flux:link href="https://laravel.com/docs/releases">Laravel's support policy</flux:link></li>
                        <li><flux:link href="https://packagist.org/apis">Packagist security advisories API</flux:link></li>
                    </ul>
                </x-card>
                <x-card heading="Related">
                    <ul class="list-bullets text-[15px]/[1.7]">
                        @if ($article)
                            <li>
                                <flux:link
                                    href="{{ $article->url() }}"
                                    wire:navigate.hover
                                >
                                    PHP 8.2 end of life and Laravel
                                </flux:link>
                            </li>
                        @endif

                        <li>
                            <flux:link
                                href="{{ route('services.laravel-php-contractor') }}"
                                wire:navigate.hover
                            >
                                Laravel and PHP contracting
                            </flux:link>
                        </li>
                        <li>
                            <flux:link
                                href="{{ route('services.app-rescue') }}"
                                wire:navigate.hover
                            >
                                App rescue
                            </flux:link>
                        </li>
                        <li>
                            <flux:link
                                href="{{ route('app-security-review') }}"
                                wire:navigate.hover
                            >
                                App security review
                            </flux:link>
                            and the
                            <flux:link
                                href="{{ route('app-security-review') }}#php-patch-check"
                                wire:navigate.hover
                            >
                                PHP patch and upgrade check
                            </flux:link>
                        </li>
                    </ul>
                </x-card>
                @unless ($needsHelp)
                    <flux:text class="copy text-sm">
                        <flux:link
                            href="{{ route('contact') }}"
                            wire:navigate.hover
                        >
                            Want a second opinion on your upgrade path?
                        </flux:link>
                    </flux:text>
                @endunless
            </div>
        </x-section>
    </main>
</x-layout.main>
