@php
    use App\Seo\Seo;

    $situations = [
        'The app is live and people are signing up, but nobody has checked who can read what in the database.',
        'Keys, tokens or other secrets are in the repo or the browser.',
        'You\'re not sure the backups exist, or nobody has ever test-restored one.',
        'The developer who built it left without a handover.',
        'There are no tests, so you can\'t tell what a change will break.',
        'Someone deploys by hand, and each release is a risk.',
        'It runs a PHP or Laravel version that is past end of life.',
        'Pages load whole tables, so they get slower as the data grows.',
        'Queued jobs keep failing.',
        'Nobody understands how the hosting is set up.',
    ];

    $faqs = [
        [
            'question' => 'Do I have to start with the review?',
            'answer' => 'No. We start with a conversation about the app. If you want fixes, I need to read the code before I can give you a price for them, and the review is how I do that. The review is a fixed $750, and that fee comes off the fix work if you go ahead with me. If you only need PHP checked and an upgrade plan, the [PHP patch and upgrade check](' . route('app-security-review') . '#php-patch-check) covers that instead.',
        ],
        [
            'question' => 'Is this a penetration test?',
            'answer' => 'No. It\'s a review of the code and setup you share, with a written report. It isn\'t a penetration test, and it doesn\'t certify the app as secure.',
        ],
        [
            'question' => 'Can you take over hosting?',
            'answer' => 'Once the fixes are in, I can quote for hosting, backups and patching. I don\'t publish a monthly price, because it depends on the app.',
        ],
        [
            'question' => 'Can you invoice in another currency?',
            'answer' => 'The review is priced in US dollars. I\'m happy to quote the same amount in GBP, euro, or your local currency.',
        ],
        [
            'question' => 'Who owns everything afterwards?',
            'answer' => 'You do. Code, repo, keys and accounts are all handed over once the work\'s paid for.',
        ],
        [
            'question' => 'What stacks do you rescue?',
            'answer' => 'Laravel and PHP first, and other stacks when the job needs it. My most recent contract was a plain PHP 8 back end.',
        ],
    ];

    $breadcrumbs = ['homepage' => 'Home', 'services' => 'Services', 'services.app-rescue' => 'App rescue'];
@endphp

<x-layout.main
    :schema="[
        Seo::webPage('WebPage', 'services.app-rescue'),
        Seo::service(
            name: 'App rescue',
            description: 'Finding and fixing what is exposed or slow in apps built in a hurry, then getting them hosted, backed up and patched. Remote, by a contractor via Mellor Code Ltd.',
            routeName: 'services.app-rescue',
        ),
        Seo::breadcrumbs($breadcrumbs),
        Seo::faqPage($faqs),
    ]"
>
    <main>
        <x-page-head
            title="Fixing apps that were built in a hurry"
            label="03 — Services"
            :$breadcrumbs
        >
            <flux:text class="lede">
                If your app was built fast, by a team in a hurry or with AI tools, and real users are on it now, I can make it safer to keep
                running. I find what's exposed or slow, fix it, and get it hosted, backed up and patched properly. I work as a contractor
                via Mellor Code Ltd, remotely.
            </flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="text-body">
                Need another developer on your team instead? See
                <flux:link href="{{ route('services.laravel-php-contractor') }}" wire:navigate.hover>Laravel & PHP contracting</flux:link>.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-page-head>

        <x-section
            title="Is this for you?"
            label="01"
        >
            <flux:text class="copy">
                This is for live Laravel or PHP apps that were built quickly and haven't had a proper security, performance or hosting
                check. These are common signs that an app needs rescuing:
            </flux:text>
            <x-card>
                <ul class="list-bullets text-[15px]/[1.7]">
                    @foreach ($situations as $situation)
                        <li>{{ $situation }}</li>
                    @endforeach
                </ul>
            </x-card>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                A prototype that isn't in production yet belongs on
                <flux:link href="{{ route('services.ai-prototype-to-production') }}" wire:navigate.hover>AI prototype to production</flux:link>,
                and a live app that's already in trouble belongs here.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="What does a rescue or takeover look like?"
            label="02"
        >
            <flux:text class="copy">
                We talk about the app first. I do the written review or check that applies, then quote for the work. Once we agree what to
                do, I do it and hand over the code, repo, keys and accounts.
            </flux:text>
            <ul
                class="grid gap-4 sm:grid-cols-2"
                role="list"
            >
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Security fixes"
                        icon="key-round"
                    >
                        Exposed keys and secrets, database access rules (policies and mass assignment on Laravel), auth flows, and file
                        storage.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Performance"
                        icon="database"
                    >
                        Slow queries and pages that load too much. I find them and change them to fetch only the data they need.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Hosting, backups and patching"
                        icon="server"
                    >
                        Somewhere sensible to run it, backups that have been restored at least once, and PHP, Node and packages kept up to
                        date. If you only need PHP checked and an upgrade plan, the smaller
                        <flux:link href="{{ route('app-security-review') }}#php-patch-check">PHP patch and upgrade check</flux:link>
                        covers that.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Handover"
                        icon="package"
                    >
                        You get the code, repo, keys and accounts.
                    </x-card>
                </li>
            </ul>
        </x-section>

        <x-section
            title="How does a rescue start?"
            label="03"
        >
            <flux:text class="copy">
                It starts with a conversation. If a written review or check applies, I do that next. Then I send you a quote.
            </flux:text>
            <ol class="list-decimal space-y-2 ps-5 text-[15px]/[1.7]">
                <li>You tell me what the app does, what it's built with and what's worrying you.</li>
                {{-- format-ignore-start --}}
                <li>
                    If you want fixes, I do the
                    <flux:link href="{{ route('app-security-review') }}" wire:navigate.hover>app security review</flux:link>:
                    $750 fixed, with a written report in 5 working days, every issue ranked, and a fix estimate for each. The price is in
                    US dollars. I'm happy to quote the same amount in GBP, euro, or your local currency if that's easier.
                    If you only need PHP checked and an upgrade plan, I do the
                    <flux:link href="{{ route('app-security-review') }}#php-patch-check">PHP patch and upgrade check</flux:link> instead.
                </li>
                {{-- format-ignore-end --}}
                <li>I quote for the fixes, the upgrade or the contract work, and we agree what to do.</li>
                <li>I make the fixes and review each one before it lands. If you hire me for the fixes, the $750 comes off the bill.</li>
                <li>If you want, I can quote for keeping the app hosted, backed up and patched afterwards.</li>
            </ol>
        </x-section>

        <x-section
            title="Can the rescue include a PHP 8.4 upgrade?"
            label="04"
        >
            <flux:text class="copy">
                Yes, if the review or the $295
                <flux:link href="{{ route('app-security-review') }}#php-patch-check">PHP patch and upgrade check</flux:link>
                shows that it is the right move.
            </flux:text>
            <flux:text class="copy">
                The check finds the PHP that is actually running and gives you a written upgrade plan, including which version to move to,
                8.4 or 8.5. A larger upgrade, such as leaving PHP 8.2, is quoted separately. If you book that work within 30 days, the $295
                comes off the bill.
            </flux:text>
        </x-section>

        <x-section
            title="Why trust me with it?"
            label="05"
        >
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                I'm a production engineer. When the php2shell PHP vulnerability landed, I flagged it to my client's team on release day. On
                my own server, I moved three production sites onto a patched PHP build the same day, with no downtime.
                <flux:link href="{{ route('app-security-review') }}" wire:navigate.hover>More on the security review page</flux:link>.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-faq
            :items="$faqs"
            label="06"
        />

        <x-section
            title="Related services"
            label="07"
        >
            <ul class="list-bullets text-[15px]/[1.7]">
                <li>
                    <flux:link
                        href="{{ route('services') }}"
                        wire:navigate.hover
                    >
                        All services
                    </flux:link>
                    compares app rescue with contracting, the security review and the PHP patch check.
                </li>
                <li>
                    <flux:link
                        href="{{ route('app-security-review') }}"
                        wire:navigate.hover
                    >
                        App security review
                    </flux:link>
                    is the $750 review I do before I quote for fixes.
                </li>
                <li>
                    <flux:link
                        href="{{ route('services.laravel-php-contractor') }}"
                        wire:navigate.hover
                    >
                        Laravel & PHP contracting
                    </flux:link>
                    is for when you need a developer on the team after the fixes.
                </li>
            </ul>
        </x-section>

        <x-contact-band
            title="Tell me what the app does"
            label="08"
            button="Get in touch"
        >
            Tell me what it's built with and what's worrying you. I reply the same day.
        </x-contact-band>
    </main>
</x-layout.main>
