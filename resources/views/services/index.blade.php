@php
    use App\Seo\Seo;

    $options = [
        [
            'icon' => 'code',
            'heading' => 'Laravel & PHP contracting',
            'situation' => 'You need another developer on a Laravel or PHP codebase.',
            'route' => 'services.laravel-php-contractor',
            'price' => null,
        ],
        [
            'icon' => 'package',
            'heading' => 'Laravel and PHP upgrades',
            'situation' => 'Your Laravel or PHP app is behind a supported version, or still on PHP 8.2, and you want the upgrade done for you.',
            'route' => 'services.laravel-php-upgrades',
            'price' => null,
        ],
        [
            'icon' => 'shield',
            'heading' => 'App rescue',
            'situation' => 'Your app was built fast, it\'s live, and you\'re worried about what\'s exposed, slow or not backed up.',
            'route' => 'services.app-rescue',
            'price' => null,
        ],
        [
            'icon' => 'lock',
            'heading' => 'App security review',
            'situation' => 'You want to know what\'s wrong before you decide anything.',
            'route' => 'app-security-review',
            'price' => '$750 fixed, with a written report in 5 working days.',
        ],
        [
            'icon' => 'server',
            'heading' => 'PHP patch and upgrade check',
            'situation' => 'You want to know your PHP is patched and what to upgrade to.',
            'route' => 'app-security-review',
            'anchor' => 'php-patch-check',
            'price' => '$295 fixed.',
        ],
    ];

    $facts = [
        'Business' => 'Mellor Code Ltd, registered in England and Wales, company no. 17369266',
        'Who you work with' => 'Chris Mellor directly, a contractor via Mellor Code Ltd',
        'Where' => 'Remote, with clients worldwide. I work flexibly across time zones and can adapt to your team\'s working hours, whether you\'re in the UK, EU or US.',
        'Main stack' => 'Laravel, PHP 8, Livewire, Vue.js, Inertia.js, Alpine.js, Tailwind CSS',
        'Testing and delivery' => 'Pest, PHPUnit, CI, Docker',
        'Services' => 'Laravel & PHP contracting, Laravel and PHP upgrades, app rescue, app security review, PHP patch and upgrade check',
        'Pricing' => 'Security review $750 fixed. PHP patch and upgrade check $295 fixed. I can quote in GBP, euro, or your local currency.',
        'Availability' => 'Available now',
        'Response time' => 'Same day',
    ];

    $faqs = [
        [
            'question' => 'Do you work with clients outside the UK?',
            'answer' => 'Yes. I work remotely and take on clients worldwide, including UK, EU and US teams. I invoice through Mellor Code Ltd, a UK limited company (company no. 17369266), on a business-to-business basis.',
        ],
        [
            'question' => 'What\'s the difference between app rescue and the security review?',
            'answer' => 'The [security review](' . route('app-security-review') . ') is a fixed $750 look at the code and setup, with a written report in 5 working days. [App rescue](' . route('services.app-rescue') . ') is the fix work that follows. The review fee comes off the bill if you hire me to make the fixes.',
        ],
        [
            'question' => 'Do you only work in Laravel?',
            'answer' => 'Laravel and PHP first, and other stacks when the job needs it. My most recent contract was a plain PHP 8 back end with no framework.',
        ],
        [
            'question' => 'Do you use AI to write code?',
            'answer' => 'Yes. AI writes a lot of my code, mostly through Claude Code, and I review all of it before it lands, security included.',
        ],
        [
            'question' => 'Who owns the code?',
            'answer' => 'You do. Once the work\'s paid for, I hand over everything: code, repo, keys and accounts.',
        ],
    ];

    $breadcrumbs = ['homepage' => 'Home', 'services' => 'Services'];

    $serviceNodes = [
        Seo::service(name: 'Laravel & PHP contracting', description: 'Remote Laravel and PHP contract development: features, fixes, integrations and releases.', routeName: 'services.laravel-php-contractor'),
        Seo::service(name: 'App rescue', description: 'Finding and fixing what is exposed or slow in apps built in a hurry, then getting them hosted, backed up and patched. Remote, by a contractor via Mellor Code Ltd.', routeName: 'services.app-rescue'),
        Seo::service(name: 'App security review', description: 'A fixed $750 review of the code and setup you share, with a written report in 5 working days.', routeName: 'app-security-review', offer: ['price' => '750', 'priceCurrency' => 'USD']),
    ];
@endphp

<x-layout.main
    :schema="[
        [
            ...Seo::webPage('CollectionPage', 'services'),
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => array_map(
                    fn (array $node, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'item' => ['@id' => $node['@id']]],
                    $serviceNodes,
                    array_keys($serviceNodes),
                ),
            ],
        ],
        ...$serviceNodes,
        Seo::breadcrumbs($breadcrumbs),
        Seo::faqPage($faqs),
    ]"
>
    <main>
        <x-page-head
            title="Laravel & PHP services"
            label="03 — Services"
            :$breadcrumbs
        >
            <flux:text class="lede">
                I'm Chris Mellor, a remote Laravel and PHP contractor via Mellor Code Ltd. I do contract development on your team, fix apps
                that were built in a hurry, and run fixed-price security reviews and PHP patch checks. I'm available now and take on clients
                worldwide.
            </flux:text>
        </x-page-head>

        <x-section
            title="Which service do you need?"
            label="01"
        >
            <flux:text class="copy">Pick the situation that matches, then read the short answer below or open the service page.</flux:text>
            <ul
                class="grid gap-4"
                role="list"
            >
                @foreach ($options as $option)
                    <li class="flex">
                        <x-card
                            class="flex-1"
                            :heading="$option['heading']"
                            :icon="$option['icon']"
                        >
                            <p>If: {{ $option['situation'] }}</p>
                            @if ($option['price'])
                                <p class="text-ink mt-2 font-semibold">{{ $option['price'] }}</p>
                            @endif

                            <x-slot:footer>
                                @isset($option['anchor'])
                                    <flux:link href="{{ route($option['route']) }}#{{ $option['anchor'] }}">
                                        {{ $option['heading'] }}
                                    </flux:link>
                                @else
                                    <flux:link
                                        href="{{ route($option['route']) }}"
                                        wire:navigate.hover
                                    >
                                        {{ $option['heading'] }}
                                    </flux:link>
                                @endisset
                            </x-slot>
                        </x-card>
                    </li>
                @endforeach
            </ul>
        </x-section>

        <x-section
            title="Can you upgrade a Laravel app to PHP 8.4?"
            label="02"
        >
            <flux:text class="copy">
                Yes. I can check the PHP that is actually running, write an upgrade plan, and do the upgrade work.
            </flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                The starting point is a fixed $295
                <flux:link href="{{ route('app-security-review') }}#php-patch-check">PHP patch and upgrade check</flux:link>,
                written up within one working day. It covers the PHP and Laravel versions on each server and in each Docker image,
                whether the server is actually patched, end-of-life dates, risky php.ini settings, and which PHP version to move to.
                A larger upgrade, such as leaving PHP 8.2 before its security fixes end on 31 December 2026, is quoted after that.
                If you book the upgrade work or the full security review within 30 days, the $295 comes off that bill.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="What does a security review cover?"
            label="03"
        >
            <flux:text class="copy">
                A fixed $750 review of the code and setup you share, with a written report in 5 working days.
            </flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                Every issue is ranked, explained in plain English, and given a fix estimate. It isn't a penetration test, and it doesn't
                certify the app as secure. If you hire me to make the fixes, the $750 comes off the bill. That fix work is
                <flux:link href="{{ route('services.app-rescue') }}" wire:navigate.hover>app rescue</flux:link>.
                The full list of what I check is on the
                <flux:link href="{{ route('app-security-review') }}" wire:navigate.hover>app security review</flux:link>
                page.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="How does an engagement start?"
            label="04"
        >
            <flux:text class="copy">
                I reply the same day. I write the spec first, then build, then do a code and security review before anything merges.
            </flux:text>
            <flux:text class="copy">
                I review everything before it lands, whether I wrote it or an AI agent did. Once the work is paid for, everything is handed
                over: code, repo, keys and accounts.
                <flux:link
                    href="{{ route('cv') }}"
                    wire:navigate.hover
                >
                    How I work, in full
                </flux:link>
            </flux:text>
        </x-section>

        <x-section
            title="Key facts"
            label="05"
        >
            <dl class="grid gap-x-6 gap-y-3 text-[15px]/[1.7] sm:grid-cols-[max-content_1fr]">
                @foreach ($facts as $term => $detail)
                    <dt class="text-ink font-semibold">{{ $term }}</dt>
                    <dd class="text-body">{{ $detail }}</dd>
                @endforeach

                <dt class="text-ink font-semibold">Recent clients</dt>
                <dd class="text-body">
                    PoweredByRental, App-Hive, 16Personalities.
                    <flux:link
                        href="{{ route('portfolio') }}"
                        wire:navigate.hover
                    >
                        See the portfolio
                    </flux:link>
                </dd>
            </dl>
        </x-section>

        <x-faq
            :items="$faqs"
            label="06"
        />

        <x-contact-band
            title="Tell me what you're building"
            label="07"
            button="Get in touch"
        >
            Send a few lines about the project and what you need. I reply the same day.
        </x-contact-band>
    </main>
</x-layout.main>
