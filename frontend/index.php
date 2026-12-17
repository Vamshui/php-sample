<?php
// Public frontend. Calls the private API at API_URL from the server side.

$apiUrl = rtrim(getenv('API_URL') ?: 'http://localhost:4000', '/');

function api(string $path, array $query = []): array
{
    global $apiUrl;
    $url = $apiUrl . $path . ($query ? '?' . http_build_query($query) : '');
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['ok' => $res !== false && $status < 400, 'status' => $status, 'data' => json_decode((string) $res, true), 'error' => $err];
}

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$num = fn($n) => $n === null ? '—' : number_format((int) $n);
$initials = fn($name) => implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $name), 0, 2)));

$colors = [
    'India' => '#1d4ed8', 'Australia' => '#b7791f', 'West Indies' => '#9b1c1c',
    'South Africa' => '#15803d', 'Sri Lanka' => '#1e40af', 'Pakistan' => '#166534',
];
$color = fn($country) => $colors[$country] ?? '#475569';

// Where to anchor each photo inside the portrait frame so faces stay visible.
$focus = [
    'Sachin Tendulkar' => '50% 12%', 'Don Bradman' => '50% 15%', 'Ricky Ponting' => '50% 18%',
    'Brian Lara' => '50% 20%', 'Rahul Dravid' => '50% 15%', 'Viv Richards' => '50% 25%',
    'MS Dhoni' => '50% 15%', 'Kapil Dev' => '50% 20%', 'Jacques Kallis' => '50% 15%',
    'Shane Warne' => '50% 15%', 'Muttiah Muralitharan' => '50% 20%', 'Wasim Akram' => '50% 0%',
];

// Initials show as a placeholder behind the photo and as the fallback if it fails to load.
$photo = fn($p, $extra = '') => '<div class="photo" style="--c:' . $color($p['country']) . '"><span class="initials">'
    . $h($initials($p['name'])) . '</span>'
    . ($p['image_url'] ? '<img src="' . $h($p['image_url']) . '" alt="' . $h($p['name']) . '" style="object-position:'
        . $h($focus[$p['name']] ?? '50% 15%') . '" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">' : '')
    . $extra . '</div>';

$id = (int) ($_GET['id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$role = trim($_GET['role'] ?? '');
$country = trim($_GET['country'] ?? '');
$hasFilters = $q !== '' || $role !== '' || $country !== '';

$player = null;
$players = [];
$filters = ['roles' => [], 'countries' => []];
$stats = null;

if ($id) {
    $result = api("/players/$id");
    $player = $result['ok'] ? $result['data'] : null;
} else {
    $result = api('/players', array_filter(['q' => $q, 'role' => $role, 'country' => $country]));
    $players = $result['ok'] ? $result['data'] : [];
    $f = api('/filters');
    if ($f['ok']) {
        $filters = $f['data'];
    }
    $s = api('/stats');
    $stats = $s['ok'] ? $s['data'] : null;
}
$apiDown = !$result['ok'] && $result['status'] !== 404;
$pageTitle = $player ? $player['name'] . ' · Cricket Legends' : 'Cricket Legends';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Profiles, photos and career stats of the greatest cricketers of all time.">
<title><?= $h($pageTitle) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E🏏%3C/text%3E%3C/svg%3E">
<style>
  :root {
    --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; --bg: #f6f7f9; --card: #fff;
    --brand: #0f5132; --brand-2: #16a34a; --dark: #0a1f17; --gold: #f5b301;
    --radius: 14px; --shadow: 0 1px 2px rgba(15,23,42,.06), 0 4px 16px rgba(15,23,42,.06);
  }
  * { box-sizing: border-box; }
  html { scroll-behavior: smooth; }
  body { margin: 0; font-family: -apple-system, "Segoe UI", Roboto, Inter, system-ui, sans-serif; background: var(--bg); color: var(--ink); line-height: 1.5; -webkit-font-smoothing: antialiased; }
  a { color: inherit; }
  .wrap { max-width: 1120px; margin: 0 auto; padding: 0 1.25rem; }

  /* Navbar */
  .nav { position: sticky; top: 0; z-index: 10; background: rgba(10,31,23,.92); backdrop-filter: blur(8px); border-bottom: 1px solid rgba(255,255,255,.08); }
  .nav .wrap { display: flex; align-items: center; justify-content: space-between; height: 62px; }
  .logo { display: flex; align-items: center; gap: .6rem; color: #fff; text-decoration: none; font-weight: 700; letter-spacing: .2px; font-size: 1.1rem; }
  .logo .mark { width: 34px; height: 34px; border-radius: 9px; background: linear-gradient(135deg, var(--brand-2), var(--gold)); display: grid; place-items: center; font-size: 1.1rem; }
  .nav a.link { color: #cbd5e1; text-decoration: none; font-size: .92rem; padding: .4rem .8rem; border-radius: 8px; }
  .nav a.link:hover { color: #fff; background: rgba(255,255,255,.08); }

  /* Hero */
  .hero { background: radial-gradient(1200px 400px at 80% -10%, rgba(245,179,1,.18), transparent 60%), linear-gradient(135deg, var(--dark), var(--brand)); color: #fff; padding: 3.5rem 0 4.5rem; }
  .eyebrow { display: inline-block; font-size: .78rem; letter-spacing: .14em; text-transform: uppercase; color: var(--gold); font-weight: 600; margin-bottom: .8rem; }
  .hero h1 { margin: 0 0 .6rem; font-size: clamp(2rem, 5vw, 3.2rem); line-height: 1.1; letter-spacing: -.02em; }
  .hero p { margin: 0; max-width: 560px; color: #cbd5e1; font-size: 1.05rem; }
  .kpis { display: flex; flex-wrap: wrap; gap: 2.2rem; margin-top: 2rem; }
  .kpi b { display: block; font-size: 1.7rem; letter-spacing: -.01em; }
  .kpi span { font-size: .8rem; color: #94a3b8; text-transform: uppercase; letter-spacing: .08em; }

  /* Toolbar */
  .toolbar { margin-top: -2rem; background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow); padding: .9rem; display: flex; flex-wrap: wrap; gap: .6rem; position: relative; z-index: 2; }
  .toolbar input, .toolbar select { height: 44px; padding: 0 .9rem; border: 1px solid var(--line); border-radius: 10px; font-size: .95rem; background: #fff; color: var(--ink); font-family: inherit; }
  .toolbar input { flex: 1 1 220px; }
  .toolbar select { flex: 0 1 180px; }
  .toolbar input:focus, .toolbar select:focus { outline: 2px solid var(--brand-2); outline-offset: -1px; border-color: transparent; }
  .btn { height: 44px; padding: 0 1.3rem; border: 0; border-radius: 10px; background: var(--brand); color: #fff; font-weight: 600; font-size: .95rem; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; text-decoration: none; }
  .btn:hover { background: #0c4129; }
  .btn.ghost { background: transparent; color: var(--muted); border: 1px solid var(--line); }
  .btn.ghost:hover { background: #f1f5f9; }
  .count { margin: 1.6rem 0 1rem; color: var(--muted); font-size: .92rem; }
  .count b { color: var(--ink); }

  /* Cards */
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1.25rem; padding-bottom: 3.5rem; }
  .card { display: block; text-decoration: none; background: var(--card); border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); transition: transform .2s, box-shadow .2s; }
  .card:hover { transform: translateY(-4px); box-shadow: 0 2px 4px rgba(15,23,42,.06), 0 14px 30px rgba(15,23,42,.14); }
  .photo { position: relative; aspect-ratio: 4 / 5; background: linear-gradient(160deg, var(--c), #0f172a); overflow: hidden; display: grid; place-items: center; }
  .photo .initials { font-size: 3.2rem; font-weight: 700; color: rgba(255,255,255,.85); }
  .photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
  .card:hover .photo img { transform: scale(1.05); }
  .card .photo::after { content: ""; position: absolute; inset: auto 0 0 0; height: 45%; background: linear-gradient(to top, rgba(10,20,15,.75), transparent); pointer-events: none; }
  .chip { position: absolute; z-index: 1; top: .75rem; left: .75rem; display: inline-flex; align-items: center; gap: .4rem; background: rgba(255,255,255,.94); color: var(--ink); font-size: .75rem; font-weight: 600; padding: .25rem .6rem; border-radius: 99px; }
  .chip i { width: 8px; height: 8px; border-radius: 50%; background: var(--c); display: inline-block; }
  .photo h3 { position: absolute; z-index: 1; left: 1rem; right: 1rem; bottom: .85rem; margin: 0; color: #fff; font-size: 1.2rem; line-height: 1.2; text-shadow: 0 1px 6px rgba(0,0,0,.4); }
  .card .body { padding: .9rem 1rem 1rem; }
  .sub { margin: 0 0 .75rem; color: var(--muted); font-size: .85rem; }
  .sub b { color: var(--brand); font-weight: 600; }
  .mini { display: grid; grid-template-columns: repeat(3, 1fr); gap: .4rem; border-top: 1px solid var(--line); padding-top: .75rem; }
  .mini div { text-align: center; }
  .mini b { display: block; font-size: 1rem; }
  .mini span { font-size: .68rem; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }

  /* Detail */
  .crumbs { padding: 1.5rem 0 1rem; font-size: .9rem; color: var(--muted); }
  .crumbs a { text-decoration: none; color: var(--brand); font-weight: 500; }
  .profile { display: grid; grid-template-columns: 340px 1fr; gap: 2.2rem; align-items: start; padding-bottom: 3.5rem; }
  .profile .photo { border-radius: var(--radius); box-shadow: var(--shadow); }
  .profile .photo .initials { font-size: 5rem; }
  .credit { font-size: .78rem; color: var(--muted); margin-top: .6rem; }
  .credit a { color: var(--brand); }
  .tag { display: inline-flex; align-items: center; gap: .45rem; background: #dcfce7; color: #166534; font-size: .8rem; font-weight: 600; padding: .25rem .75rem; border-radius: 99px; }
  .profile h1 { margin: .7rem 0 .3rem; font-size: clamp(1.9rem, 4vw, 2.6rem); letter-spacing: -.02em; line-height: 1.1; }
  .profile .meta { color: var(--muted); }
  .profile .bio { font-size: 1.08rem; color: #334155; margin: 1.2rem 0 1.6rem; max-width: 60ch; }
  .panels { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; }
  .panel { background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow); padding: 1.1rem 1.2rem; }
  .panel h4 { margin: 0 0 .8rem; font-size: .8rem; letter-spacing: .1em; text-transform: uppercase; color: var(--brand); }
  .panel dl { margin: 0; display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
  .panel dt { font-size: .7rem; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
  .panel dd { margin: 0; font-size: 1.45rem; font-weight: 700; letter-spacing: -.01em; }

  .err { background: #fee2e2; color: #991b1b; padding: .9rem 1rem; border-radius: 10px; margin: 1.2rem 0; }
  .empty { text-align: center; padding: 3rem 1rem; color: var(--muted); background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow); margin-bottom: 3.5rem; }
  footer { background: var(--dark); color: #94a3b8; font-size: .85rem; padding: 2rem 0; }
  footer .wrap { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .8rem; }
  footer small { opacity: .7; }

  @media (max-width: 760px) {
    .profile { grid-template-columns: 1fr; }
    .profile .photo { max-width: 340px; }
    .toolbar select, .toolbar .btn { flex: 1 1 140px; justify-content: center; }
  }
</style>
</head>
<body>
<nav class="nav">
  <div class="wrap">
    <a class="logo" href="/"><span class="mark">🏏</span> Cricket Legends</a>
    <a class="link" href="/">All players</a>
  </div>
</nav>

<?php if ($apiDown): ?>
  <div class="wrap"><p class="err">Cannot reach the API at <?= $h($apiUrl) ?>. <?= $h($result['error']) ?></p></div>
<?php endif; ?>

<?php if ($id): ?>
  <main class="wrap">
    <div class="crumbs"><a href="/">All players</a> / <?= $player ? $h($player['name']) : 'Not found' ?></div>
    <?php if ($player): ?>
      <section class="profile">
        <div>
          <?= $photo($player) ?>
          <p class="credit">Photo: <a href="https://en.wikipedia.org/wiki/<?= $h(rawurlencode(str_replace(' ', '_', $player['name']))) ?>" target="_blank" rel="noopener">Wikipedia / Wikimedia Commons</a></p>
        </div>
        <div>
          <span class="tag"><?= $h($player['role']) ?></span>
          <h1><?= $h($player['name']) ?></h1>
          <div class="meta"><?= $h($player['country']) ?> · Born <?= (int) $player['born_year'] ?></div>
          <p class="bio"><?= $h($player['bio']) ?></p>
          <div class="panels">
            <div class="panel">
              <h4>Test career</h4>
              <dl>
                <div><dt>Matches</dt><dd><?= $num($player['tests']) ?></dd></div>
                <div><dt>Runs</dt><dd><?= $num($player['test_runs']) ?></dd></div>
                <div><dt>Wickets</dt><dd><?= $num($player['test_wickets']) ?></dd></div>
              </dl>
            </div>
            <div class="panel">
              <h4>ODI career</h4>
              <dl>
                <div><dt>Matches</dt><dd><?= $num($player['odis']) ?></dd></div>
                <div><dt>Runs</dt><dd><?= $num($player['odi_runs']) ?></dd></div>
                <div><dt>Wickets</dt><dd><?= $num($player['odi_wickets']) ?></dd></div>
              </dl>
            </div>
          </div>
        </div>
      </section>
    <?php elseif (!$apiDown): ?>
      <div class="empty">Player not found. <a href="/">Back to all players</a></div>
    <?php endif; ?>
  </main>
<?php else: ?>
  <header class="hero">
    <div class="wrap">
      <span class="eyebrow">Hall of fame</span>
      <h1>The greatest names<br>in cricket history</h1>
      <p>Explore profiles, photos and career numbers of the batters, bowlers and all-rounders who defined the game.</p>
      <?php if ($stats): ?>
        <div class="kpis">
          <div class="kpi"><b><?= $num($stats['players']) ?></b><span>Legends</span></div>
          <div class="kpi"><b><?= $num($stats['countries']) ?></b><span>Countries</span></div>
          <div class="kpi"><b><?= $num($stats['test_runs']) ?></b><span>Combined Test runs</span></div>
          <div class="kpi"><b><?= $num($stats['test_wickets']) ?></b><span>Combined Test wickets</span></div>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <main class="wrap">
    <form class="toolbar" method="get" action="/">
      <input type="search" name="q" value="<?= $h($q) ?>" placeholder="Search players by name…" aria-label="Search players">
      <select name="country" aria-label="Country">
        <option value="">All countries</option>
        <?php foreach ($filters['countries'] as $c): ?>
          <option <?= $c === $country ? 'selected' : '' ?>><?= $h($c) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="role" aria-label="Role">
        <option value="">All roles</option>
        <?php foreach ($filters['roles'] as $r): ?>
          <option <?= $r === $role ? 'selected' : '' ?>><?= $h($r) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn">Search</button>
      <?php if ($hasFilters): ?><a class="btn ghost" href="/">Reset</a><?php endif; ?>
    </form>

    <?php if (!$apiDown): ?>
      <p class="count">Showing <b><?= count($players) ?></b> <?= count($players) === 1 ? 'player' : 'players' ?></p>
    <?php endif; ?>

    <?php if ($players): ?>
      <div class="grid">
        <?php foreach ($players as $p): ?>
          <a class="card" href="/?id=<?= (int) $p['id'] ?>">
            <?= $photo($p, '<span class="chip"><i></i>' . $h($p['country']) . '</span><h3>' . $h($p['name']) . '</h3>') ?>
            <div class="body">
              <p class="sub"><b><?= $h($p['role']) ?></b> · b. <?= (int) $p['born_year'] ?></p>
              <div class="mini">
                <div><b><?= $num($p['test_runs']) ?></b><span>Test runs</span></div>
                <div><b><?= $num($p['odi_runs']) ?></b><span>ODI runs</span></div>
                <div><b><?= $num($p['test_wickets']) ?></b><span>Test wkts</span></div>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php elseif (!$apiDown): ?>
      <div class="empty">No players match your search. <a href="/">Clear filters</a></div>
    <?php endif; ?>
  </main>
<?php endif; ?>

<footer>
  <div class="wrap">
    <span>© Cricket Legends · Photos from Wikimedia Commons (free licenses)</span>
    <small>frontend (PHP) → api (PHP, :4000) → db (Postgres 17)</small>
  </div>
</footer>
</body>
</html>
