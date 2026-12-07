<?php
// SERVICES – the public catalog: search, categories, one service by slug, and price/duration formatting.

require_once __DIR__ . '/database.php';
 
//from url to "hot-stone-massage". is it slug?
function validServiceSlug(mixed $value): bool
{
    return is_string($value) && strlen($value) <= 150 
        && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value) === 1; // lowercase letters/numbers, single hyphens between words
}

// Reads ?q= and ?category= from the URL and returns [search text, category slug or 'all'].
function serviceSearchCriteria(array $input): array
{
    $query = $input['q'] ?? '';
    $category = $input['category'] ?? 'all'; // either a category slug or the special value 'all' for no filter
    if (!is_string($query) || !is_string($category) // ?q[]=x would be an array
        || !mb_check_encoding([$query, $category], 'UTF-8') //  valid text?
        || mb_strlen($query, 'UTF-8') > 150 || mb_strlen($category, 'UTF-8') > 100) { // not too long
        throw new InvalidArgumentException('Please enter a valid search term and category.'); 
    }

    $category = trim($category); 
    return [trim($query), $category === '' ? 'all' : $category]; //  ['massage', 'facial'] or ['massage', 'all']
}

// All services, or only those matching the search text and/or category.
function fetchServices(string $query = '', string $category = 'all'): array
{
    $sql = 'SELECT s.*, c.name AS category_name, c.slug AS category_slug
            FROM services AS s INNER JOIN categories AS c ON c.id = s.category_id';
    $conditions = []; // fixed SQL pieces written here; user text only goes in through :query / :category
    $parameters = [];

    if ($query !== '') { 
        //ajax search: the user typed something in the search box. 
        // Match it against the catalog fields visitors can see
        // Match literal text (including % and _) against the catalog fields visitors can see.
        $conditions[] = "LOCATE(:query, CONCAT_WS(' ',
            s.name, s.short_description, c.name, CONCAT(FORMAT(s.price, 0), ' VND'), s.price,
            CASE WHEN s.duration_min_minutes = s.duration_max_minutes THEN s.duration_min_minutes
                 ELSE CONCAT(s.duration_min_minutes, '–', s.duration_max_minutes) END, 'min'
        )) > 0"; 
        $parameters['query'] = $query;
    }
    // The category filter is optional. 'all' means no filter, otherwise match the category slug.
    if ($category !== 'all') {
        $conditions[] = 'c.slug = :category';
        $parameters['category'] = $category;
    }
    // If both filters are applied, the WHERE clause will have two conditions joined by AND
    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions); // "WHERE LOCATE(...) > 0 AND c.slug = :category"
    }

    $statement = databaseConnection()->prepare($sql . ' ORDER BY s.id');
    $statement->execute($parameters);

    return $statement->fetchAll();
}

// fetch All categories for the filter buttons
function fetchCategories(): array
{
    $statement = databaseConnection()->query( // no user input in this SQL
        'SELECT id, name, slug, description FROM categories ORDER BY id'
    );

    return $statement->fetchAll();
}

// One service for the detail page, or null if the slug does not exist
function fetchServiceBySlug(string $slug): ?array
{
    // keep user supplied slugs separate from SQL instructions.
    $statement = databaseConnection()->prepare(
        'SELECT s.*, c.name AS category_name, c.slug AS category_slug
         FROM services AS s
         INNER JOIN categories AS c ON c.id = s.category_id
         WHERE s.slug = :slug
         LIMIT 1'
    );
    $statement->execute(['slug' => $slug]);
    $service = $statement->fetch(); // false when no row is found

    return $service === false ? null : $service;
}

// 1200000 → "1,200,000 VND"
function formatServicePrice(array $service): string
{
    return number_format((float) $service['price'], 0, '.', ',') . ' VND';
}

// 60, 60 → "60 min"; 60, 90 → "60–90 min"
function formatServiceDuration(array $service): string
{
    $minimum = (int) $service['duration_min_minutes'];
    $maximum = (int) $service['duration_max_minutes'];

    return ($minimum === $maximum ? (string) $minimum : $minimum . '–' . $maximum) . ' min';
}
