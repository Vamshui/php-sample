<?php
// Private JSON API (port 4000). Talks to Postgres through DATABASE_URL.

header('Content-Type: application/json');

const SEED = [
    // name, country, role, born, tests, test_runs, test_wkts, odis, odi_runs, odi_wkts, bio
    ['Sachin Tendulkar', 'India', 'Batter', 1973, 200, 15921, 46, 463, 18426, 154, 'The "Master Blaster" holds the record for most Test runs and is the only player with 100 international centuries.'],
    ['Don Bradman', 'Australia', 'Batter', 1908, 52, 6996, null, null, null, null, 'Widely regarded as the greatest batter ever, with a Test average of 99.94.'],
    ['Ricky Ponting', 'Australia', 'Batter', 1974, 168, 13378, null, 375, 13704, 3, 'Aggressive captain who led Australia to two World Cup titles in 2003 and 2007.'],
    ['Brian Lara', 'West Indies', 'Batter', 1969, 131, 11953, null, 299, 10405, null, 'Left-hander who scored 400 not out in a Test, still the highest individual Test score.'],
    ['Rahul Dravid', 'India', 'Batter', 1973, 164, 13288, 1, 344, 10889, 4, 'Known as "The Wall" for his rock-solid defence and concentration.'],
    ['Viv Richards', 'West Indies', 'Batter', 1952, 121, 8540, 32, 187, 6721, 118, 'Fearless attacking batter who dominated bowlers through the 1970s and 80s.'],
    ['MS Dhoni', 'India', 'Wicketkeeper-Batter', 1981, 90, 4876, null, 350, 10773, 1, 'Captained India to the 2007 T20 World Cup and the 2011 ODI World Cup.'],
    ['Kapil Dev', 'India', 'All-rounder', 1959, 131, 5248, 434, 225, 3783, 253, 'Led India to its first World Cup win in 1983.'],
    ['Jacques Kallis', 'South Africa', 'All-rounder', 1975, 166, 13289, 292, 328, 11579, 273, 'One of the finest all-rounders, with over 10,000 runs and 250 wickets in both Tests and ODIs.'],
    ['Shane Warne', 'Australia', 'Bowler', 1969, 145, 3154, 708, 194, 1018, 293, 'Leg-spin magician famous for the "Ball of the Century" in 1993.'],
    ['Muttiah Muralitharan', 'Sri Lanka', 'Bowler', 1972, 133, 1261, 800, 350, 674, 534, 'Highest wicket-taker in Test cricket with 800 wickets.'],
    ['Wasim Akram', 'Pakistan', 'Bowler', 1966, 104, 2898, 414, 356, 3717, 502, 'Left-arm fast bowler and master of reverse swing.'],
];

// Freely licensed photos from Wikimedia Commons.
const IMAGES = [
    'Sachin Tendulkar' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3e/The_cricket_legend_Sachin_Tendulkar_at_the_Oval_Maidan_in_Mumbai_During_the_Duke_and_Duchess_of_Cambridge_Visit%2826271019082%29.jpg/500px-The_cricket_legend_Sachin_Tendulkar_at_the_Oval_Maidan_in_Mumbai_During_the_Duke_and_Duchess_of_Cambridge_Visit%2826271019082%29.jpg',
    'Don Bradman' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/d8/Don_Bradman_1930.jpg/500px-Don_Bradman_1930.jpg',
    'Ricky Ponting' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/49/Ricky_Ponting_2015.jpg/500px-Ricky_Ponting_2015.jpg',
    'Brian Lara' => 'https://upload.wikimedia.org/wikipedia/commons/9/92/Brian_Lara_at_2012_Mumbai_Marathon_pre_bash.jpg',
    'Rahul Dravid' => 'https://upload.wikimedia.org/wikipedia/commons/1/17/Rahul_Dravid_in_2024.jpg',
    'Viv Richards' => 'https://upload.wikimedia.org/wikipedia/commons/3/3c/Vivian_richards_crop.jpg',
    'MS Dhoni' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/d5/MS_Dhoni_%28Prabhav_%2723_-_RiGI_2023%29.jpg/500px-MS_Dhoni_%28Prabhav_%2723_-_RiGI_2023%29.jpg',
    'Kapil Dev' => 'https://upload.wikimedia.org/wikipedia/commons/8/88/Kapil_Dev_at_Equation_sports_auction_%283x4_cropped%29.jpg',
    'Jacques Kallis' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/7c/Jacques_Kallis_6.jpg/500px-Jacques_Kallis_6.jpg',
    'Shane Warne' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/ff/Shane_Warne_February_2015.jpg/500px-Shane_Warne_February_2015.jpg',
    'Muttiah Muralitharan' => 'https://upload.wikimedia.org/wikipedia/commons/c/c6/Photograph_of_Muttiah_Muralitharan.jpg',
    'Wasim Akram' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f4/Wasim-akram-gesf-2018-7878.jpg/500px-Wasim-akram-gesf-2018-7878.jpg',
];

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $url = parse_url(getenv('DATABASE_URL') ?: '');
    if (!$url || empty($url['host'])) {
        throw new RuntimeException('DATABASE_URL is not set or invalid');
    }
    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s',
        $url['host'],
        $url['port'] ?? 5432,
        ltrim($url['path'] ?? '', '/')
    );
    $pdo = new PDO($dsn, urldecode($url['user'] ?? ''), urldecode($url['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS players (
        id SERIAL PRIMARY KEY,
        name TEXT NOT NULL,
        country TEXT NOT NULL,
        role TEXT NOT NULL,
        born_year INT NOT NULL,
        tests INT, test_runs INT, test_wickets INT,
        odis INT, odi_runs INT, odi_wickets INT,
        bio TEXT NOT NULL,
        image_url TEXT
    )');
    $pdo->exec('ALTER TABLE players ADD COLUMN IF NOT EXISTS image_url TEXT');
    if ((int) $pdo->query('SELECT COUNT(*) FROM players')->fetchColumn() === 0) {
        $ins = $pdo->prepare('INSERT INTO players
            (name, country, role, born_year, tests, test_runs, test_wickets, odis, odi_runs, odi_wickets, bio)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        foreach (SEED as $row) {
            $ins->execute($row);
        }
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM players WHERE image_url IS NULL')->fetchColumn() > 0) {
        $upd = $pdo->prepare('UPDATE players SET image_url = ? WHERE name = ? AND image_url IS NULL');
        foreach (IMAGES as $name => $url) {
            $upd->execute([$url, $name]);
        }
    }
    return $pdo;
}

function respond(int $status, $data): void
{
    http_response_code($status);
    if ($data !== null) {
        echo json_encode($data);
    }
    exit;
}

$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

try {
    if ($path === '/health') {
        db()->query('SELECT 1');
        respond(200, ['status' => 'ok']);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        respond(405, ['error' => 'method not allowed']);
    }

    if ($path === '/players') {
        $where = [];
        $args = [];
        if (($q = trim($_GET['q'] ?? '')) !== '') {
            $where[] = 'name ILIKE ?';
            $args[] = "%$q%";
        }
        if (($role = trim($_GET['role'] ?? '')) !== '') {
            $where[] = 'role = ?';
            $args[] = $role;
        }
        if (($country = trim($_GET['country'] ?? '')) !== '') {
            $where[] = 'country = ?';
            $args[] = $country;
        }
        $sql = 'SELECT * FROM players' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY name';
        $stmt = db()->prepare($sql);
        $stmt->execute($args);
        respond(200, $stmt->fetchAll());
    }

    if ($path === '/stats') {
        respond(200, db()->query('SELECT COUNT(*) AS players, COUNT(DISTINCT country) AS countries,
            COALESCE(SUM(test_runs), 0) AS test_runs, COALESCE(SUM(test_wickets), 0) AS test_wickets FROM players')->fetch());
    }

    if ($path === '/filters') {
        $pdo = db();
        respond(200, [
            'roles' => $pdo->query('SELECT DISTINCT role FROM players ORDER BY role')->fetchAll(PDO::FETCH_COLUMN),
            'countries' => $pdo->query('SELECT DISTINCT country FROM players ORDER BY country')->fetchAll(PDO::FETCH_COLUMN),
        ]);
    }

    if (preg_match('#^/players/(\d+)$#', $path, $m)) {
        $stmt = db()->prepare('SELECT * FROM players WHERE id = ?');
        $stmt->execute([$m[1]]);
        $row = $stmt->fetch();
        $row ? respond(200, $row) : respond(404, ['error' => 'not found']);
    }

    respond(404, ['error' => 'not found']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'internal error']);
}
