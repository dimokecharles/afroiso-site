<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Post;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Pages without a database record, found by their name or the words people use for them. */
    private const PAGES = [
        ['About AfroISO', 'about', 'Who we are, our vision and mission.', 'about institute vision mission who we are harare'],
        ['Consulting', 'consulting', 'ISO implementation, gap analysis, internal audits and certification support.', 'consulting consultancy implementation gap analysis audit certification support'],
        ['Publications', 'publications', 'Books and magazines on ISO standards.', 'publications books magazines standards order'],
        ['Verify a certificate', 'verify', 'Check that an AfroISO certificate is genuine.', 'verify certificate number qr check genuine'],
        ['Contact us', 'contact', 'Phone, email, address and an enquiry form.', 'contact phone email address enquiry whatsapp location map'],
        ['Training courses', 'courses.index', 'All courses, start dates and fees.', 'training courses calendar dates fees enrol e-learning'],
    ];

    public function index(Request $request)
    {
        $term = trim(preg_replace('/\s+/', ' ', (string) $request->query('q', '')));
        $term = mb_substr($term, 0, 80);
        $courses = $publications = $posts = collect();
        $pages = [];

        if (mb_strlen($term) >= 2) {
            $courses = Course::published()
                ->where(fn (Builder $query) => $this->matching($query, ['title', 'code', 'category', 'summary', 'description'], $term))
                ->limit(20)->get();
            $publications = Publication::published()
                ->where(fn (Builder $query) => $this->matching($query, ['title', 'description'], $term))
                ->limit(20)->get();
            $posts = Post::published()
                ->where(fn (Builder $query) => $this->matching($query, ['title', 'excerpt', 'body'], $term))
                ->limit(20)->get();
            $pages = collect(self::PAGES)
                ->filter(fn (array $page) => collect(preg_split('/\s+/', mb_strtolower($term)))->every(fn (string $word) => str_contains(mb_strtolower($page[0].' '.$page[3]), $word)))
                ->map(fn (array $page) => ['title' => $page[0], 'url' => route($page[1]), 'note' => $page[2]])
                ->values()->all();
        }

        return view('pages.search', [
            'term' => $term,
            'tooShort' => $term !== '' && mb_strlen($term) < 2,
            'courses' => $courses,
            'publications' => $publications,
            'posts' => $posts,
            'pages' => $pages,
            'total' => $courses->count() + $publications->count() + $posts->count() + count($pages),
        ]);
    }

    /** Every word must appear in at least one of the columns. */
    private function matching(Builder $query, array $columns, string $term): void
    {
        foreach (preg_split('/\s+/', $term) as $word) {
            $like = '%'.addcslashes($word, '\\%_').'%';
            $query->where(function (Builder $inner) use ($columns, $like) {
                foreach ($columns as $column) {
                    $inner->orWhere($column, 'like', $like);
                }
            });
        }
    }
}
