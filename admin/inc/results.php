<?php
/**
 * Exam results (toppers) + student achievers on achievements.html.
 * Same pattern as the gallery: JSON state, HTML rendered between markers,
 * and a parser so the page itself is the source after a restore.
 */

if (!defined('NPC_ADMIN')) {
    http_response_code(403);
    exit;
}

define('RESULTS_FILE', ADMIN_DATA . '/results.json');
const RESULTS_PAGE = 'achievements.html';
const TOPPERS_START = '<!-- TOPPERS:START (managed by /admin - edits here are overwritten on publish) -->';
const TOPPERS_END = '<!-- TOPPERS:END -->';
const ACHIEVERS_START = '<!-- ACHIEVERS:START (managed by /admin - edits here are overwritten on publish) -->';
const ACHIEVERS_END = '<!-- ACHIEVERS:END -->';
const RESULT_STREAMS = ['Science', 'Commerce'];
const RESULT_YEAR_RE = '~(II PU Board Exam Toppers |toppers of the )\d{4}-\d{2}~';

function results_load(): array
{
    $data = read_json(RESULTS_FILE, null);
    return is_array($data) && isset($data['toppers'], $data['achievers'], $data['year']) ? $data : results_parse_html();
}

function results_between(string $html, string $start, string $end): ?string
{
    $s = strpos($html, $start);
    $e = strpos($html, $end);
    if ($s === false || $e === false || $e < $s) {
        return null;
    }
    return substr($html, $s + strlen($start), $e - $s - strlen($start));
}

/** Read results straight from the page (first run / after restore). */
function results_parse_html(): array
{
    $html = (string)file_get_contents(SITE_ROOT . '/' . RESULTS_PAGE);
    $txt = fn($s) => html_entity_decode($s, ENT_QUOTES, 'UTF-8');
    $data = ['year' => '', 'toppers' => [], 'achievers' => []];
    if (preg_match('~II PU Board Exam Toppers (\d{4}-\d{2})~', $html, $m)) {
        $data['year'] = $m[1];
    }

    $parts = preg_split('~<h3 class="hon-ribbon">([^<]*)</h3>~', (string)results_between($html, TOPPERS_START, TOPPERS_END), -1, PREG_SPLIT_DELIM_CAPTURE);
    for ($i = 1; $i + 1 < count($parts); $i += 2) {
        preg_match_all('~<article class="hon-card">.*?<img src="([^"]*)".*?<strong>([\d.]+)%</strong>.*?hon-card__name">(.*?)</h4>~s', $parts[$i + 1], $top, PREG_SET_ORDER);
        preg_match_all('~<li><img src="([^"]*)"[^>]*><div><span>(.*?)</span><strong>([\d.]+)%~s', $parts[$i + 1], $rest, PREG_SET_ORDER);
        $rows = array_merge(
            array_map(fn($r) => [$r[1], $r[2], $r[3]], $top),
            array_map(fn($r) => [$r[1], $r[3], $r[2]], $rest)
        );
        foreach ($rows as $n => [$src, $pct, $name]) {
            $data['toppers'][] = [
                // Stable id so the forms still match on the next request.
                'id' => substr(md5('t' . $parts[$i] . $n . $src), 0, 12),
                'name' => $txt($name), 'percent' => $pct, 'stream' => $parts[$i], 'photo' => $txt($src),
            ];
        }
    }

    preg_match_all(
        '~<article class="hon-join">.*?<img src="([^"]*)".*?hon-join__name">(.*?)</h3>.*?hon-join__course">(.*?)</p>.*?<span>Joined</span>(.*?)</p>~s',
        (string)results_between($html, ACHIEVERS_START, ACHIEVERS_END),
        $m,
        PREG_SET_ORDER
    );
    foreach ($m as $n => $r) {
        $data['achievers'][] = [
            'id' => substr(md5('a' . $n . $r[1]), 0, 12),
            'name' => $txt($r[2]), 'course' => $txt($r[3]), 'college' => $txt($r[4]), 'photo' => $txt($r[1]),
        ];
    }
    return $data;
}

/** Toppers of one stream, highest percentage first (ties keep their order). */
function results_sorted(array $toppers, string $stream): array
{
    $rows = array_values(array_filter($toppers, fn($t) => $t['stream'] === $stream));
    usort($rows, fn($a, $b) => (float)$b['percent'] <=> (float)$a['percent']);
    return $rows;
}

function results_img(array $p, int $size): string
{
    return '<img src="' . h($p['photo']) . '" alt="' . h($p['name']) . '" width="' . $size . '" height="' . $size . '" loading="lazy">';
}

const RESULTS_LAUREL = '<svg class="hon-laurel" aria-hidden="true"><use href="#honLaurel"/></svg>';

function results_render_toppers(array $toppers): string
{
    $out = "\n";
    foreach (RESULT_STREAMS as $stream) {
        $rows = results_sorted($toppers, $stream);
        if (!$rows) {
            continue;
        }
        $out .= '            <h3 class="hon-ribbon">' . h($stream) . "</h3>\n            <div class=\"hon-top\">\n";
        foreach (array_slice($rows, 0, 3) as $t) {
            $out .= "                <article class=\"hon-card\">\n"
                . '                    <div class="hon-card__photo">' . RESULTS_LAUREL . results_img($t, 80) . "</div>\n"
                . '                    <div class="hon-card__score"><span>Top Score</span><strong>' . h($t['percent']) . "%</strong></div>\n"
                . '                    <h4 class="hon-card__name">' . h($t['name']) . "</h4>\n"
                . "                </article>\n";
        }
        $out .= "            </div>\n";
        if (count($rows) > 3) {
            $out .= "            <ul class=\"hon-list\">\n";
            foreach (array_slice($rows, 3) as $t) {
                $out .= '                <li>' . results_img($t, 76) . '<div><span>' . h($t['name']) . '</span><strong>' . h($t['percent']) . "%</strong></div></li>\n";
            }
            $out .= "            </ul>\n";
        }
    }
    if ($out === "\n") {
        $out .= "            <p class=\"achieve-section__subtitle\" style=\"text-align:center\">Results will be published here soon.</p>\n";
    }
    return $out . '            ';
}

function results_render_achievers(array $achievers): string
{
    $out = "\n            <div class=\"hon-joined\">\n";
    foreach ($achievers as $a) {
        $out .= "                <article class=\"hon-join\">\n"
            . "                    <div class=\"hon-join__top\">\n"
            . '                        <div class="hon-card__photo">' . RESULTS_LAUREL . results_img($a, 64) . "</div>\n"
            . '                        <h3 class="hon-join__name">' . h($a['name']) . "</h3>\n"
            . "                    </div>\n"
            . '                    <p class="hon-join__course">' . h($a['course']) . "</p>\n"
            . '                    <p class="hon-join__college"><span>Joined</span>' . h($a['college']) . "</p>\n"
            . "                </article>\n";
    }
    return $out . "            </div>\n            ";
}

/** Put $data into the page HTML. */
function results_apply(string $html, array $data): string
{
    foreach ([
        [TOPPERS_START, TOPPERS_END, results_render_toppers($data['toppers'])],
        [ACHIEVERS_START, ACHIEVERS_END, results_render_achievers($data['achievers'])],
    ] as [$start, $end, $body]) {
        if (results_between($html, $start, $end) === null) {
            throw new RuntimeException('Results markers are missing in achievements.html. Contact the web developer.');
        }
        $s = strpos($html, $start) + strlen($start);
        $html = substr($html, 0, $s) . $body . substr($html, strpos($html, $end));
    }
    return preg_replace_callback(RESULT_YEAR_RE, fn($m) => $m[1] . $data['year'], $html);
}

/** Change the results, back up the site, then save JSON and rewrite the page. */
function results_update(string $label, callable $change): void
{
    with_lock(function () use ($label, $change) {
        $data = $change(results_load());
        $path = SITE_ROOT . '/' . RESULTS_PAGE;
        $html = results_apply((string)file_get_contents($path), $data);
        make_backup($label);
        write_json(RESULTS_FILE, $data);
        atomic_write($path, $html);
    });
}

function results_find(array $rows, string $id): int
{
    foreach ($rows as $i => $r) {
        if ($r['id'] === $id) {
            return $i;
        }
    }
    throw new RuntimeException('Student not found. Reload the page and try again.');
}

// ---------- Form input ----------
function results_text(string $field, string $label, int $max = 80): string
{
    $v = trim(preg_replace('/\s+/u', ' ', (string)($_POST[$field] ?? '')));
    if ($v === '') {
        throw new RuntimeException($label . ' cannot be empty.');
    }
    return mb_substr($v, 0, $max);
}

function results_percent(): string
{
    $v = trim(str_replace(['%', ','], ['', '.'], (string)($_POST['percent'] ?? '')));
    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $v) || (float)$v > 100 || (float)$v <= 0) {
        throw new RuntimeException('Percentage must be a number up to 100, like 95.83.');
    }
    $v = number_format((float)$v, 2, '.', '');
    return rtrim(rtrim($v, '0'), '.');
}

function results_stream(): string
{
    $v = (string)($_POST['stream'] ?? '');
    if (!in_array($v, RESULT_STREAMS, true)) {
        throw new RuntimeException('Please choose Science or Commerce.');
    }
    return $v;
}

function results_year(): string
{
    $v = trim((string)($_POST['year'] ?? ''));
    if (!preg_match('/^(20\d{2})-(\d{2})$/', $v, $m) || ((int)$m[1] + 1) % 100 !== (int)$m[2]) {
        throw new RuntimeException('Batch year must look like 2026-27.');
    }
    return $v;
}

/** New photo path, or null when no file was chosen. */
function results_photo(string $name): ?string
{
    $file = uploaded_files('photo')[0] ?? ['error' => UPLOAD_ERR_NO_FILE];
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return process_upload($file, 'results', safe_slug($name) . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)), 400)['jpg'];
}

/** Handle a results_* POST action. Returns the success message. */
function results_action(string $action): string
{
    $id = (string)($_POST['id'] ?? '');
    switch ($action) {
        case 'results_year':
            $year = results_year();
            results_update('Changed results batch to ' . $year, fn($d) => ['year' => $year] + $d);
            return 'Batch year changed to ' . $year . '.';

        case 'results_new_batch':
            $year = results_year();
            results_update('Started new batch ' . $year, fn($d) => ['year' => $year, 'toppers' => []] + $d);
            return 'New batch ' . $year . ' started. Now add the toppers. You can bring the old list back from History.';

        case 'results_topper_save':
            $row = ['name' => results_text('name', 'Name'), 'percent' => results_percent(), 'stream' => results_stream()];
            if ($id === '' && (uploaded_files('photo')[0]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                throw new RuntimeException('Please choose a photo of the student.');
            }
            $photo = results_photo($row['name']);
            results_update(($id === '' ? 'Added topper ' : 'Edited topper ') . $row['name'], function ($d) use ($id, $row, $photo) {
                if ($id === '') {
                    $d['toppers'][] = ['id' => bin2hex(random_bytes(6))] + $row + ['photo' => $photo];
                } else {
                    $i = results_find($d['toppers'], $id);
                    $d['toppers'][$i] = $row + ($photo ? ['photo' => $photo] : []) + $d['toppers'][$i];
                }
                return $d;
            });
            return $row['name'] . ' saved.';

        case 'results_achiever_save':
            $row = ['name' => results_text('name', 'Name'), 'course' => results_text('course', 'Course'), 'college' => results_text('college', 'College', 120)];
            $from = (string)($_POST['photo_from'] ?? '');
            $photo = results_photo($row['name']);
            if ($id === '' && !$photo && $from === '') {
                throw new RuntimeException('Please choose a photo, or pick a topper whose photo should be used.');
            }
            results_update(($id === '' ? 'Added achiever ' : 'Edited achiever ') . $row['name'], function ($d) use ($id, $row, $photo, $from) {
                if (!$photo && $from !== '') {
                    $photo = $d['toppers'][results_find($d['toppers'], $from)]['photo'];
                }
                if ($id === '') {
                    array_unshift($d['achievers'], ['id' => bin2hex(random_bytes(6))] + $row + ['photo' => $photo]);
                } else {
                    $i = results_find($d['achievers'], $id);
                    $d['achievers'][$i] = $row + ($photo ? ['photo' => $photo] : []) + $d['achievers'][$i];
                }
                return $d;
            });
            return $row['name'] . ' saved.';

        case 'results_delete':
            $list = ($_POST['list'] ?? '') === 'achievers' ? 'achievers' : 'toppers';
            results_update('Removed a student from ' . $list, function ($d) use ($list, $id) {
                array_splice($d[$list], results_find($d[$list], $id), 1);
                return $d;
            });
            return 'Student removed. You can bring them back from History.';
    }
    throw new RuntimeException('Unknown action.');
}
