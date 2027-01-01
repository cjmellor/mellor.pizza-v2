@php
    use App\Seo\Seo;

    $answer = 'I upgrade Laravel and PHP apps that have fallen behind, one supported version at a time. I check what is running first, add tests around the paths your business can\'t have break, then move versions in stages and plan the release. The same approach works for other PHP apps, not only Laravel.';

    $guide = '/articles/upgrade-php-version-laravel';
    $checker = '/php-laravel-end-of-life-checker';
    $patchCheck = route('app-security-review') . '#php-patch-check';
    $eolArticle = route('articles.show', 'php-8-2-end-of-life-laravel');

    $situations = ['The app runs PHP 8.2 or an older version.', 'The app is two or more Laravel major versions behind.', 'Your host or a Composer package needs a newer PHP or Laravel version than you run.'];

    $steps = [
        'Audit the PHP version, the Laravel version and every Composer package.',
        'Add tests around sign-in, payments and the other paths the business relies on.',
        'Upgrade one major version at a time, in order, with the tests passing at each step.',
        'Update or replace the packages that don\'t support the new versions.',
        'Release to production on a planned date, with a backup and a rollback path.',
        'If you want help to stay current afterwards, I quote for it separately.',
    ];

    $faqs = [
        [
            'question' => 'Can you upgrade several major versions at once?',
            'answer' => 'Not in one jump. I upgrade one major version at a time, in order, and the tests must pass before the next step. Laravel 9 to 12 is three upgrades: 9 to 10, 10 to 11, then 11 to 12.',
        ],
        [
            'question' => 'Will the upgrade take the app down?',
            'answer' => 'I\'ve never had downtime from an upgrade. I plan each release with a backup and a rollback path. That\'s my experience, not a guarantee for every app.',
        ],
        [
            'question' => 'The app has no tests. Can it still be upgraded?',
            'answer' => 'Yes. I add tests around the paths that matter first, such as sign-in and payments. Then I upgrade.',
        ],
        [
            'question' => 'Is it better to upgrade or rebuild?',
            'answer' => 'It depends on the app, and the diagnosis tells us which. If the code works and the business relies on it, a staged upgrade keeps it running. If it was never maintainable, [app rescue](' . route('services.app-rescue') . ') or a wider conversation is the better start.',
        ],
        [
            'question' => 'Do you also upgrade PHP and the server?',
            'answer' => 'Yes, when reaching a supported version needs it. I plan the PHP runtime, the Docker images or host, and the app together.',
        ],
        [
            'question' => 'How does an upgrade start?',
            'answer' => 'With the [PHP patch and upgrade check](' . $patchCheck . '), or a conversation if you already know you need a major Laravel upgrade. Then I send a written plan and a quote.',
        ],
        [
            'question' => 'Do you only upgrade Laravel?',
            'answer' => 'No. Laravel and PHP come first, and plain PHP apps follow the same process. I bring other stacks up to date when the job needs it.',
        ],
    ];

    $breadcrumbs = ['homepage' => 'Home', 'services' => 'Services', 'services.laravel-php-upgrades' => 'Laravel and PHP upgrades'];
@endphp

<x-layout.main
    :schema="[
        [...Seo::webPage('WebPage', 'services.laravel-php-upgrades'), 'inLanguage' => 'en-GB'],
        Seo::service(
            name: 'Laravel and PHP upgrades',
            description: $answer,
            routeName: 'services.laravel-php-upgrades',
        ),
        Seo::breadcrumbs($breadcrumbs),
        Seo::faqPage($faqs),
    ]"
>
    <main>
        <x-page-head
            title="Laravel and PHP upgrades"
            label="03 — Services"
            :$breadcrumbs
        >
            <flux:text class="lede">{{ $answer }}</flux:text>
            <flux:text class="text-body">
                This is my Laravel upgrade service. Laravel and PHP come first, and I bring other stacks up to date when the job needs it.
            </flux:text>
        </x-page-head>

        {{-- format-ignore-start --}}
        <x-section title="Key takeaways" label="01">
            <ol class="list-decimal space-y-2 ps-5 text-[15px]/[1.7]">
                <li>PHP 8.2 reached end of life on 31 December 2026 and gets no more security fixes. It's no longer on <flux:link href="https://www.php.net/supported-versions.php">php.net's supported versions page</flux:link>. My <flux:link href="{{ $eolArticle }}" wire:navigate.hover>PHP 8.2 article</flux:link> covers what to check.</li>
                <li>Check the versions you actually run before you plan the jump. Use the <flux:link href="{{ $checker }}">PHP and Laravel end-of-life checker</flux:link>, or book the <flux:link href="{{ $patchCheck }}">PHP patch and upgrade check</flux:link>.</li>
                <li>Upgrades go wrong when several major versions move at once with no tests. I stage the work and keep a rollback path.</li>
                <li>To do it yourself, follow the <flux:link href="{{ $guide }}">step-by-step upgrade guide</flux:link>. This page is for when you want the work done for you.</li>
            </ol>
            <flux:text class="text-body text-sm">Dates checked against php.net on 1 January 2027.</flux:text>
        </x-section>
        {{-- format-ignore-end --}}

        <x-section
            title="Why does staying on a supported version matter?"
            label="02"
        >
            <flux:text class="copy">
                An unsupported version gets no security fixes, and the longer you wait, the bigger the upgrade.
            </flux:text>
            <ul
                class="grid gap-4 sm:grid-cols-2"
                role="list"
            >
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Security support ends"
                    >
                        When a PHP version reaches end of life, php.net stops releasing fixes for it, security fixes included. PHP 8.2
                        reached that point on 31 December 2026.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Hosts retire old PHP"
                    >
                        Hosting providers and Docker base images stop offering old PHP versions. When that happens, you upgrade on their
                        schedule, not yours.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Packages drop old versions"
                    >
                        Composer packages release new versions that need a newer PHP or Laravel. If you stay behind, you stop getting their
                        fixes too.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="The gap grows"
                    >
                        Each major version you skip adds its breaking changes to the next upgrade. One version is a contained job. Several
                        at once is where upgrades go wrong.
                    </x-card>
                </li>
            </ul>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                For the dates on your versions, use the <flux:link href="{{ $checker }}">PHP and Laravel end-of-life checker</flux:link>. The <flux:link href="{{ $guide }}">upgrade guide</flux:link> has the compatibility table.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="Is this for you?"
            label="03"
        >
            <flux:text class="copy">
                It's for a Laravel or PHP app that is several versions behind, or still on PHP 8.2, and that you can't afford to break.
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
                It isn't for rebuilding a product that was never maintainable. That may be <flux:link href="{{ route('services.app-rescue') }}" wire:navigate.hover>app rescue</flux:link> or a wider conversation.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="How does an upgrade start?"
            label="04"
        >
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                It starts with a diagnosis of what is actually running. For most apps that's the <flux:link href="{{ $patchCheck }}">PHP patch and upgrade check</flux:link>. If you already know you need a major Laravel upgrade, we start with a conversation instead.
            </flux:text>
            {{-- format-ignore-end --}}
            <flux:text class="copy">After the diagnosis, you get a written plan and a quote.</flux:text>
        </x-section>

        <x-section
            title="What does the work include?"
            label="05"
        >
            <flux:text class="copy">An upgrade runs in six steps, from audit to release.</flux:text>
            <ol class="list-decimal space-y-2 ps-5 text-[15px]/[1.7]">
                @foreach ($steps as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                AI does the mechanical work, such as deprecation sweeps and reading Rector and PHPStan output. I review every change, and the tests decide what merges. The commands are in the <flux:link href="{{ $guide }}">upgrade guide</flux:link>.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        {{-- format-ignore-start --}}
        <x-section title="When isn't Laravel Shift enough?" label="06">
            <flux:text class="copy">
                When the app has custom code, packages that hold back the new version, or too few tests to show it still works afterwards. <flux:link href="https://laravelshift.com">Laravel Shift</flux:link> automates the routine changes in a Laravel upgrade, and <flux:link href="https://laravel.com/docs/11.x/upgrade">Laravel's own upgrade guide</flux:link> suggests it. On a tidy app with good tests, it may do most of the work.
            </flux:text>
            <flux:text class="copy">
                <flux:link href="https://laravelshift.com/faq">Shift's FAQ</flux:link> says it can't always finish, because of custom code and changes in third-party packages. It leaves a comment on its pull request for each change it can't make reliably. That work needs a person.
            </flux:text>
            <flux:text class="copy">
                I review what the automated upgrade changed and finish what it left, and the tests decide what merges. If you've already run Shift, I can start from its pull request.
            </flux:text>
        </x-section>
        {{-- format-ignore-end --}}

        <x-section
            title="Will the upgrade take the app down?"
            label="07"
        >
            <flux:text class="copy">
                I've never had downtime from an upgrade. I plan each release with a backup and a rollback path. That's my experience, not a
                promise for every app.
            </flux:text>
        </x-section>

        <x-section
            title="What if the app has no tests?"
            label="08"
        >
            <flux:text class="copy">
                I add tests around the paths that matter before I change any versions. Then I upgrade, and those tests check each step.
            </flux:text>
        </x-section>

        <x-section
            title="Do you also upgrade PHP and the server?"
            label="09"
        >
            <flux:text class="copy">
                Yes, when reaching a supported version needs it. I plan the PHP runtime, the Docker images or host, and the application
                together.
            </flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                The <flux:link href="{{ $patchCheck }}">PHP patch and upgrade check</flux:link> looks at what each server runs and what to upgrade to.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        {{-- format-ignore-start --}}
        <x-section title="From my own upgrades" label="10">
            <flux:text class="copy">
                I've upgraded Laravel apps through every major version: Laravel 8 to 9, 9 to 10, 10 to 11, 11 to 12 and 12 to 13. I've never had downtime from an upgrade.
            </flux:text>
            <flux:text class="copy">
                Each of those Laravel upgrades took 1 to 2 days before AI, under an hour now. That's my own experience, not a benchmark or an estimate for your app. It assumes I review every change and the test suite passes before anything merges.
            </flux:text>
            <flux:text class="copy">
                The 10 to 11 upgrade was the hardest, because so much changed. The <flux:link href="https://laravel.com/docs/11.x/releases">Laravel 11 release notes</flux:link> describe a slimmer default application structure, with fewer service providers, middleware and configuration files. Its <flux:link href="https://laravel.com/docs/11.x/upgrade">upgrade guide</flux:link> marks six changes as high impact. My work was making sure everything was still correct afterwards.
            </flux:text>
            <flux:text class="copy">
                How I handled the php2shell PHP fixes is on the <flux:link href="{{ route('app-security-review') }}" wire:navigate.hover>app security review page</flux:link>.
            </flux:text>
        </x-section>
        {{-- format-ignore-end --}}

        <x-faq
            :items="$faqs"
            label="11"
        />

        {{-- format-ignore-start --}}
        <x-section title="Related pages" label="12">
            <ul class="list-bullets text-[15px]/[1.7]">
                <li>The <flux:link href="{{ $guide }}">step-by-step upgrade guide</flux:link> is for doing the upgrade yourself.</li>
                <li>The <flux:link href="{{ $checker }}">PHP and Laravel end-of-life checker</flux:link> shows when your versions stop getting fixes.</li>
                <li>The <flux:link href="{{ $patchCheck }}">PHP patch and upgrade check</flux:link> tells you what each server runs and what to upgrade to.</li>
                <li>My <flux:link href="{{ $eolArticle }}" wire:navigate.hover>PHP 8.2 article</flux:link> covers the dates and the latest fixes.</li>
                <li><flux:link href="{{ route('articles.show', 'php-8-6-laravel') }}" wire:navigate.hover>PHP 8.6 for Laravel</flux:link> covers which Laravel versions support PHP 8.6 and what to check first.</li>
                <li><flux:link href="{{ route('services.laravel-php-contractor') }}" wire:navigate.hover>Laravel and PHP contracting</flux:link> is for work beyond the upgrade.</li>
                <li><flux:link href="{{ route('services.app-rescue') }}" wire:navigate.hover>App rescue</flux:link> is for live apps that were built in a hurry.</li>
            </ul>
            <flux:text class="text-body text-sm">
                Chris Mellor is an AI developer with a PHP and Laravel background, working remotely through Mellor Code Ltd. His <flux:link href="{{ route('cv') }}" wire:navigate.hover>CV</flux:link> has more detail, and you can <flux:link href="{{ route('contact') }}" wire:navigate.hover>get in touch</flux:link> about an upgrade.
            </flux:text>
        </x-section>
        {{-- format-ignore-end --}}

        <x-contact-band
            title="Tell me where the app is now"
            label="13"
            button="Get in touch"
        >
            Tell me the Laravel and PHP versions you're on, and what you want to move to. I work remotely with clients worldwide, and I
            reply the same day.
        </x-contact-band>
    </main>
</x-layout.main>
