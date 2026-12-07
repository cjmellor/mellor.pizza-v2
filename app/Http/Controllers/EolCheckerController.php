<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Eol\Advisories;
use App\Eol\Assessment;
use App\Eol\ComposerScan;
use App\Eol\EolData;
use App\Eol\InvalidComposerFile;
use App\Seo\Seo;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Head\Facades\Head;

final class EolCheckerController
{
    public function __construct(private readonly EolData $eol) {}

    public function show(Request $request): View
    {
        $data = $this->eol->current();
        $php = $request->query('php');
        $laravel = $request->query('laravel');
        $assessment = Assessment::forVersions($data, $this->today(), is_string($php) ? $php : null, is_string($laravel) ? $laravel : null);

        if (($request->has('php') || $request->has('laravel')) && ! $assessment->hasResult() && $assessment->errors === []) {
            $assessment->errors[] = 'Pick a PHP version, a Laravel version or both.';
        }

        return $this->page(['data' => $data, 'assessment' => $assessment]);
    }

    public function check(Request $request, Advisories $advisories): Response
    {
        $data = $this->eol->current();
        $assessment = new Assessment($data, $this->today());
        $contents = $request->input('composer');
        $scan = null;

        try {
            if (! is_string($contents) || mb_trim($contents) === '') {
                throw new InvalidComposerFile('Paste a composer.lock or composer.json file first.');
            }

            $scan = ComposerScan::parse($contents);
            $assessment = Assessment::forComposer($data, $this->today(), $scan);
        } catch (InvalidComposerFile $exception) {
            $assessment->errors[] = $exception->getMessage();
        }

        return response($this->page([
            'data' => $data,
            'assessment' => $assessment,
            'scan' => $scan,
            'advisories' => $scan?->packages ? $advisories->check($scan->packages) : null,
        ]), $assessment->errors === [] ? 200 : 422)->header('Cache-Control', 'no-store');
    }

    /**
     * @param  array<string, mixed>  $with
     */
    private function page(array $with): View
    {
        $page = Seo::page('eol-checker');

        Head::title(str_replace(' - ', " ({$this->today()->year}) - ", $page['title']))
            ->og(title: $page['title'], description: $page['description'], url: Seo::url(route('eol-checker', absolute: false)));

        return view('eol-checker', ['scan' => null, 'advisories' => null, ...$with, 'today' => $this->today()]);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')->startOfDay();
    }
}
