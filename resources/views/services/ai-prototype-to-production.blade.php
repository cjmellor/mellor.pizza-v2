@php
    use App\Seo\Seo;

    $answer = 'If you built a prototype or vibe-coded app in Cursor, Claude, Lovable, Bolt, v0 or Replit, I turn it into a production app. As a solo senior full-stack engineer, I audit, harden and ship it with real authentication, a proper database, tests, hosting and backups. I work first in PHP and Laravel, and take on other stacks when needed.';

    $signs = ['Is sign-in a placeholder, or can one user see another user\'s data?', 'Are API keys or other secrets in the browser code or in a public repo?', 'Does it work for a handful of testers, with no idea what real traffic will do to it?', 'Does every change you ask the AI tool for break something else?', 'Are there no tests, no backups and no monitoring?', 'Would a technical review by an investor or a large customer turn up problems?'];

    $faqs = [
        [
            'question' => 'How is this different from app rescue?',
            'answer' => 'App rescue is for a live app with real users that was built in a hurry. This service is for a prototype that has proved the idea but was never built to run in production. If you\'re not sure which you have, [tell me what it does](/contact) and I\'ll say which fits.',
        ],
        [
            'question' => 'Do I need to know how to code?',
            'answer' => 'No. You need to know what the product should do and who it\'s for. I explain the technical decisions in plain English and put them in writing.',
        ],
        [
            'question' => 'Which AI tools can you work from?',
            'answer' => 'I can take a prototype or vibe-coded app built in Cursor, Claude, Lovable, Bolt, v0, Replit or a similar tool. Share the code as a Git repo or an export, and I\'ll audit what\'s there before we move it to production.',
        ],
        [
            'question' => 'What happens to my existing prototype?',
            'answer' => 'It becomes the reference for what the app does. I keep the parts that will hold and rebuild the risky ones, and sometimes the demo ends up as the spec for a new codebase. I decide which after reading it.',
        ],
        [
            'question' => 'Who owns the code afterwards?',
            'answer' => 'You do. Once the work\'s paid for, I hand over the code, repo, keys and accounts.',
        ],
        [
            'question' => 'Do you only work in Laravel?',
            'answer' => 'No. I work first in PHP and Laravel, and I take on other languages and frameworks when the job needs it. On my own projects, I\'ve built a command-line tool in Go and used Python alongside Laravel.',
        ],
        [
            'question' => 'How does the work start?',
            'answer' => 'With a conversation about what the prototype does. Then I read it, write up what needs to change, and quote for the work. If the code is ready for one, the [app security review](/app-security-review) can be part of that first step.',
        ],
    ];

    $breadcrumbs = ['homepage' => 'Home', 'services' => 'Services', 'services.ai-prototype-to-production' => 'AI prototype to production'];
@endphp

<x-layout.main
    :schema="[
        [...Seo::webPage('WebPage', 'services.ai-prototype-to-production'), 'inLanguage' => 'en-GB'],
        Seo::service(
            name: 'Turn an AI prototype into a production app',
            description: $answer,
            routeName: 'services.ai-prototype-to-production',
        ),
        Seo::breadcrumbs($breadcrumbs),
        Seo::faqPage($faqs),
    ]"
>
    <main>
        <x-page-head
            title="Turn an AI prototype into a production app"
            label="03 — Services"
            :$breadcrumbs
        >
            <flux:text class="lede">{{ $answer }}</flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="text-body">
                Is the app already live, with real users, and in trouble? That's
                <flux:link href="{{ route('services.app-rescue') }}" wire:navigate.hover>app rescue</flux:link>.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-page-head>

        <x-section
            title="Key takeaways"
            label="01"
        >
            <ol class="list-decimal space-y-2 ps-5 text-[15px]/[1.7]">
                {{-- format-ignore-start --}}
                <li>
                    This is for a prototype that has proved the idea. If the app is already live with real users and in trouble, you need
                    <flux:link href="{{ route('services.app-rescue') }}" wire:navigate.hover>app rescue</flux:link>.
                </li>
                {{-- format-ignore-end --}}
                <li>
                    I treat the prototype as the brief, not the finished codebase. I keep the flows and screens that work, and replace the
                    shortcuts that won't survive real use.
                </li>
                <li>
                    Production means authentication and permissions, secrets kept out of the browser, tests, backups that have been
                    restored, and a handover of the repo, keys and accounts.
                </li>
                <li>I review every change, and tests decide what lands, including when AI does the mechanical work.</li>
            </ol>
        </x-section>

        <x-section
            title="Is this for you?"
            label="02"
        >
            <flux:text class="copy">
                It's for founders and teams with a working demo and a reason it now has to behave like a real product. That reason is
                usually real sign-ups, payments, or data you can't afford to lose.
            </flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                It isn't for a brochure site. It isn't for a live app that already needs rescuing either. For that, see
                <flux:link href="{{ route('services.app-rescue') }}" wire:navigate.hover>app rescue for rushed and AI-built apps</flux:link>.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="How is this different from app rescue?"
            label="03"
        >
            <flux:text class="copy">
                App rescue is for an app that's already live, with real users, and was built in a hurry, by a rushed team or with AI tools.
                This service is for a prototype that has proved the idea but was never built to run in production.
            </flux:text>
            <div class="article-prose">
                <table>
                    <thead>
                        <tr>
                            <th scope="col"></th>
                            <th scope="col">Prototype to production</th>
                            <th scope="col">App rescue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">What you have</th>
                            <td>A working prototype or demo</td>
                            <td>A live app with real users</td>
                        </tr>
                        <tr>
                            <th scope="row">First step</th>
                            <td>A conversation, then I read the prototype and we agree what production needs</td>
                            <td>A conversation, then the app security review if it applies</td>
                        </tr>
                        <tr>
                            <th scope="row">What you get</th>
                            <td>A maintainable production app</td>
                            <td>The live app made safer to keep running</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                If you're not sure which one fits,
                <flux:link href="{{ route('contact') }}" wire:navigate.hover>tell me what you have</flux:link>
                and I'll say which.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="What does the work include?"
            label="04"
        >
            <flux:text class="copy">
                I agree with you what production needs, fix the foundations, add tests, set up hosting, and hand everything over.
            </flux:text>
            <ul
                class="grid gap-4 sm:grid-cols-2"
                role="list"
            >
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Agree what production needs"
                        icon="file-text"
                    >
                        I read the prototype, and we agree in writing what must be true before real users arrive.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Fix the foundations"
                        icon="key-round"
                    >
                        I replace weak authentication, move secrets out of the browser and the repo, and fix a data model that won't hold.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Tests"
                        icon="shield"
                    >
                        I add tests around the paths that matter, such as sign-up, payments and anything that touches user data.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Hosting, backups and deploys"
                        icon="server"
                    >
                        Somewhere sensible to run it, backups that have been restored at least once, and a repeatable way to deploy.
                    </x-card>
                </li>
                <li class="flex sm:col-span-2">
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
            title="What happens to the existing prototype?"
            label="05"
        >
            <flux:text class="copy">
                I use it as the reference for what the product does. I don't throw it away on sight, and I don't put it straight into
                production if its foundations won't hold.
            </flux:text>
            <flux:text class="copy">
                Sometimes the right move is to rebuild the risky parts and keep the rest. Sometimes the demo is only a spec, and the
                production app is a new codebase that does the same job. I decide which after reading the code, not before.
            </flux:text>
        </x-section>

        <x-section
            title="How does the work start?"
            label="06"
        >
            <flux:text class="copy">It starts with a conversation. Then I read the prototype before I quote for anything.</flux:text>
            <ol class="list-decimal space-y-2 ps-5 text-[15px]/[1.7]">
                {{-- format-ignore-start --}}
                <li>
                    You <flux:link href="{{ route('contact') }}" wire:navigate.hover>tell me what the prototype does</flux:link>
                    and why it now needs to run as a real app.
                </li>
                <li>
                    I read the prototype. If the code is already in a shape that can be reviewed, the
                    <flux:link href="{{ route('app-security-review') }}" wire:navigate.hover>app security review</flux:link>
                    can be part of this step.
                </li>
                {{-- format-ignore-end --}}
                <li>I write up what needs to change, and quote for the work.</li>
                <li>If you go ahead, I do the work, review every change before it lands, and hand everything over.</li>
            </ol>
        </x-section>

        <x-section
            title="What stacks do you work in?"
            label="07"
        >
            <flux:text class="copy">
                I work first in PHP and Laravel, including Livewire and Vue. I take on other languages and frameworks when the job needs it.
            </flux:text>
            <flux:text class="copy">
                On my own projects, I've used AI to write a production-ready command-line tool in Go, my first Go. I've also used Python and
                PyTorch alongside Laravel.
            </flux:text>
        </x-section>

        <x-section
            title="Is your prototype being asked to do production work?"
            label="08"
        >
            <flux:text class="copy">If the answer to any of these is yes, the prototype is doing a job it wasn't built for.</flux:text>
            <x-card>
                <ul class="list-bullets text-[15px]/[1.7]">
                    @foreach ($signs as $sign)
                        <li>{{ $sign }}</li>
                    @endforeach
                </ul>
            </x-card>
        </x-section>

        <x-section
            title="What I have built"
            label="09"
        >
            <flux:text class="copy">
                These are my own projects, not client work. I built them with AI in the loop, under the same rule I'd use on your prototype:
                I review every change, and tests decide.
            </flux:text>
            <ul
                class="grid gap-4 sm:grid-cols-2"
                role="list"
            >
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Kandu"
                        subheading="In development"
                    >
                        A kanban project tracker for small teams, with no customers yet. Laravel 13, Livewire 4, Flux, Tailwind CSS,
                        PostgreSQL and Reverb, plus an MCP server so AI assistants can work with boards. I also built a production-ready Go
                        command-line tool for it.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        heading="Soloize"
                        subheading="In development"
                    >
                        A web app that splits uploaded audio or video into separate dialogue, music and effects tracks. Laravel 13, Livewire
                        4, Flux UI, Tailwind CSS, Python and PyTorch.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        href="https://glowbreak.mellor.pizza"
                        heading="Glowbreak"
                        subheading="Live"
                    >
                        A neon brick-breaker game that runs in the browser, live at glowbreak.mellor.pizza. Laravel 13, Phaser, Laravel
                        Reverb, Tailwind CSS and Pest.
                    </x-card>
                </li>
                <li class="flex">
                    <x-card
                        class="flex-1"
                        href="https://github.com/cjmellor/inbox-mcp"
                        heading="Inbox MCP"
                        subheading="Open source, MIT licence"
                    >
                        A self-hosted server that lets AI agents work with an email mailbox over IMAP and SMTP. PHP 8.4, Laravel 13,
                        laravel/mcp and ImapEngine.
                    </x-card>
                </li>
            </ul>
        </x-section>

        <x-faq
            :items="$faqs"
            label="10"
        />

        <x-section
            title="Who will do the work?"
            label="11"
        >
            <flux:text class="copy">
                I'm Chris Mellor, an AI developer with a PHP and Laravel background, working remotely through Mellor Code Ltd. You work
                directly with one senior full-stack engineer from the initial code audit through hardening and launch.
            </flux:text>
            {{-- format-ignore-start --}}
            <flux:text class="copy">
                I use AI in my day-to-day work, mostly Claude Code, and I review every change before it lands, with tests deciding. When
                the php2shell PHP vulnerability landed, I moved three production sites on my own server onto a patched PHP build the same
                day, with no downtime. There's
                <flux:link href="{{ route('app-security-review') }}" wire:navigate.hover>more on the security review page</flux:link>.
            </flux:text>
            <flux:text class="copy">
                <flux:link href="{{ route('cv') }}" wire:navigate.hover>My CV</flux:link>
                has the full background. I work with clients worldwide, and you can
                <flux:link href="{{ route('contact') }}" wire:navigate.hover>contact me about your prototype</flux:link>.
            </flux:text>
            {{-- format-ignore-end --}}
        </x-section>

        <x-section
            title="Related services"
            label="12"
        >
            <ul class="list-bullets text-[15px]/[1.7]">
                <li>
                    <flux:link
                        href="{{ route('services.app-rescue') }}"
                        wire:navigate.hover
                    >
                        App rescue
                    </flux:link>
                    is for rushed or already-live apps, including ones built with AI tools.
                </li>
                <li>
                    <flux:link
                        href="{{ route('app-security-review') }}"
                        wire:navigate.hover
                    >
                        App security review
                    </flux:link>
                    is a written review of an app that was built fast.
                </li>
                <li>
                    <flux:link
                        href="{{ route('services.laravel-php-contractor') }}"
                        wire:navigate.hover
                    >
                        Laravel & PHP contracting
                    </flux:link>
                    is for when you need another developer on an existing team.
                </li>
            </ul>
        </x-section>

        <x-contact-band
            title="Tell me what the prototype does"
            label="13"
            button="Get in touch"
        >
            Tell me what it's built with and why it now needs to run as a real app. I reply the same day.
        </x-contact-band>
    </main>
</x-layout.main>
