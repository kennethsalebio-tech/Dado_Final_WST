<?php

namespace App\Http\Queries;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EventIncludes
{
    /**
     * Relations a client may request through the include parameter.
     *
     * @var list<string>
     */
    private const ALLOWED = [
        'organizer',
        'guests',
        'expenses',
        'contributions',
        'finance',
    ];

    public function __construct(private readonly Request $request) {}

    /**
     * Map the requested includes to eager loads.
     *
     * @return list<string>
     */
    public function relations(): array
    {
        $includes = collect(explode(',', (string) $this->request->query('include')))
            ->map(fn (string $include) => trim($include))
            ->filter()
            ->unique()
            ->values();

        $unknown = $includes->diff(self::ALLOWED);

        if ($unknown->isNotEmpty()) {
            throw ValidationException::withMessages([
                'include' => 'Unknown include(s): '.$unknown->implode(', ').'.',
            ]);
        }

        $relations = array_values(array_intersect(
            $includes->all(),
            ['guests', 'expenses', 'contributions'],
        ));

        if ($includes->contains('finance')) {
            $relations = array_values(array_unique([
                ...$relations,
                'expenses',
                'contributions',
            ]));
        }

        return $relations;
    }
}
