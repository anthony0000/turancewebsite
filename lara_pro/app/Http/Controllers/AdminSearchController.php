<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LuxuryQuote;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\ProjectPaymentInvoice;
use App\Models\Proposal;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Record lookup behind the workspace search box. Full admins only, because the
 * results cross every area that staff permissions otherwise separate.
 */
class AdminSearchController extends Controller
{
    private const LIMIT_PER_TYPE = 4;

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(AdminAccess::isFullAdmin(), 403);

        $term = mb_substr(trim((string) $request->query('q')), 0, 80);

        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $results = collect()
            ->concat($this->matches(Lead::query(), ['name', 'company', 'email', 'phone'], $term)
                ->map(fn (Lead $lead): array => [
                    'type' => 'Lead',
                    'title' => $lead->displayName(),
                    'detail' => collect([$lead->company ? $lead->name : null, $lead->stageLabel()])->filter()->implode(' · '),
                    'url' => route('admin.pipeline.show', $lead),
                ]))
            ->concat($this->matches(LuxuryQuote::query(), ['quote_number', 'company_name', 'recipient_name', 'project_title'], $term)
                ->map(fn (LuxuryQuote $quote): array => [
                    'type' => 'Invoice',
                    'title' => $quote->company_name ?: $quote->recipient_name ?: $quote->quote_number,
                    'detail' => $quote->quote_number.' · $'.number_format((float) $quote->investment_amount, 0),
                    'url' => route('admin.quotes.show', $quote),
                ]))
            ->concat($this->matches(ProjectPaymentInvoice::query(), ['invoice_number', 'client_company', 'client_name', 'project_title'], $term)
                ->map(fn (ProjectPaymentInvoice $invoice): array => [
                    'type' => 'Payment',
                    'title' => $invoice->client_company ?: $invoice->project_title,
                    'detail' => $invoice->invoice_number.' · '.$invoice->currency.' '.number_format((float) $invoice->total_amount, 2),
                    'url' => route('admin.project-payments.show', $invoice),
                ]))
            ->concat($this->matches(Project::query(), ['project_number', 'name', 'client_name', 'client_company'], $term)
                ->map(fn (Project $project): array => [
                    'type' => 'Project',
                    'title' => $project->name,
                    'detail' => collect([$project->project_number, $project->client_company ?: $project->client_name])->filter()->implode(' · '),
                    'url' => route('admin.project-management.projects.show', $project),
                ]))
            ->concat($this->matches(Proposal::query(), ['proposal_number', 'title', 'client_name', 'client_company'], $term)
                ->map(fn (Proposal $proposal): array => [
                    'type' => 'Proposal',
                    'title' => $proposal->title,
                    'detail' => collect([$proposal->proposal_number, $proposal->client_company])->filter()->implode(' · '),
                    'url' => route('admin.proposals.show', $proposal),
                ]))
            ->concat($this->matches(ProjectFile::query()->with('project'), ['original_name', 'description', 'folder'], $term)
                ->map(fn (ProjectFile $file): array => [
                    'type' => 'File',
                    'title' => $file->original_name,
                    'detail' => $file->project?->name ?: 'Company documents',
                    'url' => route('admin.projects.index', ['q' => $file->original_name]),
                ]));

        return response()->json(['results' => $results->values()->all()]);
    }

    /** @param list<string> $columns */
    private function matches(Builder $query, array $columns, string $term): Collection
    {
        // "!" escapes the wildcards so a search for "50%" stays literal on every database driver.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';

        return $query
            ->where(function (Builder $nested) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $nested->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$pattern]);
                }
            })
            ->latest()
            ->limit(self::LIMIT_PER_TYPE)
            ->get();
    }
}
