<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function safe_internal_path(string $path): string
{
    $path = str_replace('\\', '/', trim($path));
    if ($path === '' || str_contains($path, '://') || str_starts_with($path, '//') || str_contains($path, '..')) {
        return 'index.php';
    }
    if (!preg_match('#^[a-zA-Z0-9_./?&=%+-]+$#', $path)) {
        return 'index.php';
    }
    return ltrim($path, '/');
}

function current_request_path(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $base = rtrim(BASE_URL, '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return ltrim($uri, '/');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function render_flash(): void
{
    $flash = pull_flash();
    if ($flash === null) {
        return;
    }
    $type = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
    echo '<div class="flash flash--' . e($type) . '" role="status">';
    echo '<p>' . e($flash['message']) . '</p>';
    echo '<button type="button" class="flash__close" aria-label="Fermer">×</button>';
    echo '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    $known = $_SESSION['csrf_token'] ?? '';
    return is_string($known) && is_string($token) && $known !== '' && hash_equals($known, $token);
}

function require_csrf(): void
{
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', COPY['csrf_invalid']);
        $back = safe_internal_path((string) ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        $base = rtrim(BASE_URL, '/');
        if ($base !== '' && str_starts_with($back, ltrim($base, '/'))) {
            $back = ltrim(substr($back, strlen(ltrim($base, '/'))), '/');
        }
        redirect($back === '' ? 'index.php' : $back);
    }
}

function format_prix(float|int|string $amount): string
{
    return number_format((float) $amount, 2, ',', ' ') . ' ' . CURRENCY;
}

function format_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $dt = new DateTime($date);
    return $dt->format('d/m/Y');
}

function format_datetime(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    return (new DateTime($date))->format('d/m/Y H:i');
}

function format_heure(?string $time): string
{
    if ($time === null || $time === '') {
        return '';
    }
    return substr($time, 0, 5);
}

function format_jour_court(string $date): string
{
    return (new DateTime($date))->format('d/m');
}

function jour_label(int $jour): string
{
    return JOURS[$jour] ?? '';
}

function service_label(string $service): string
{
    return SERVICES[$service] ?? $service;
}

function statut_commande_label(string $statut): string
{
    return STATUTS_COMMANDE[$statut] ?? $statut;
}

function statut_reservation_label(string $statut): string
{
    return STATUTS_RESERVATION[$statut] ?? $statut;
}

function mode_paiement_label(string $mode): string
{
    return MODES_PAIEMENT[$mode] ?? $mode;
}

function is_active_page(string $key): bool
{
    return ($GLOBALS['page_key'] ?? '') === $key;
}

function pagination_state(int $page, int $total, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = min(max(1, $page), $pages);
    return [
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage,
        'total' => $total,
    ];
}

function render_pagination(int $page, int $pages, array $query, string $path = 'menu.php'): void
{
    if ($pages <= 1) {
        return;
    }
    echo '<nav class="pagination" aria-label="' . e(COPY['pagination']) . '">';
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        echo pagination_link(1, $query, false, '1', $path);
    }
    for ($i = $start; $i <= $end; $i++) {
        echo pagination_link($i, $query, $i === $page, (string) $i, $path);
    }
    if ($end < $pages) {
        echo pagination_link($pages, $query, false, (string) $pages, $path);
    }
    echo '</nav>';
}

function pagination_link(int $page, array $query, bool $current, string $label, string $path): string
{
    $query['page'] = $page;
    $href = url($path) . '?' . http_build_query($query);
    $class = 'pagination__link' . ($current ? ' is-active' : '');
    $aria = $current ? ' aria-current="page"' : '';
    return '<a class="' . $class . '" href="' . e($href) . '"' . $aria . '>' . e($label) . '</a>';
}

function like_value(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

function config_site(string $cle, string $fallback): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = tous_parametres();
    }
    $value = $cache[$cle] ?? '';
    return $value !== '' ? $value : $fallback;
}

function adresse_site(): string
{
    return config_site('adresse', CONTACT_ADRESSE);
}

function telephone_site(): string
{
    return config_site('telephone', CONTACT_TELEPHONE);
}

function email_site(): string
{
    return config_site('email', CONTACT_EMAIL);
}

function capacite_creneau(): int
{
    return max(1, (int) config_site('capacite_creneau', (string) CAPACITE_CRENEAU_DEFAUT));
}

function duree_creneau(): int
{
    return max(10, (int) config_site('duree_creneau', (string) DUREE_CRENEAU_DEFAUT));
}

function places_max_reservation(): int
{
    return max(1, (int) config_site('places_max_reservation', (string) PLACES_MAX_DEFAUT));
}

function image_url(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return url(IMAGE_DEFAUT);
    }
    return url($path);
}

function etat_restaurant(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $now = new DateTime('now');
    $date = $now->format('Y-m-d');
    $jour = (int) $now->format('N');
    $closure = fermeture_couvrant($date);
    $horaires = horaires_par_jour($jour);
    $current = null;
    $time = $now->format('H:i:s');
    if ($closure === null) {
        foreach ($horaires as $row) {
            if ((int) $row['ferme'] === 1) {
                continue;
            }
            if ($time >= $row['heure_ouverture'] && $time < $row['heure_fermeture']) {
                $current = $row;
                break;
            }
        }
    }
    $cache = [
        'open' => $current !== null,
        'closure' => $closure,
        'service' => $current,
        'horaires' => $horaires,
        'jour' => $jour,
        'date' => $date,
    ];
    return $cache;
}

function is_restaurant_open_now(): bool
{
    return etat_restaurant()['open'] === true;
}

function render_badge_ouverture(): void
{
    $etat = etat_restaurant();
    if ($etat['closure'] !== null) {
        echo '<p class="open-badge open-badge--closed">' . e(COPY['closed_exception']) . '</p>';
        return;
    }
    if ($etat['open']) {
        $service = service_label((string) $etat['service']['service']);
        echo '<p class="open-badge open-badge--open">' . e(COPY['open_now']) . ' · ' . e($service) . '</p>';
        return;
    }
    echo '<p class="open-badge open-badge--closed">' . e(COPY['closed_now']) . '</p>';
}

function render_horaires_jour(array $rows): void
{
    echo '<ul class="hours-summary">';
    foreach (SERVICES as $code => $label) {
        $row = null;
        foreach ($rows as $candidate) {
            if ($candidate['service'] === $code) {
                $row = $candidate;
                break;
            }
        }
        echo '<li><span>' . e($label) . '</span> ';
        if ($row === null || (int) $row['ferme'] === 1) {
            echo e(COPY['hours_closed']);
        } else {
            echo e(format_heure($row['heure_ouverture']) . ' – ' . format_heure($row['heure_fermeture']));
        }
        echo '</li>';
    }
    echo '</ul>';
}

function render_note(float $note, int $count): void
{
    $label = $count > 0
        ? number_format($note, 1, ',', ' ') . '/5 (' . $count . ')'
        : COPY['no_rating'];
    echo '<p class="rating" aria-label="' . e(COPY['rating_label'] . ' ' . $label) . '">';
    for ($i = 1; $i <= 5; $i++) {
        $on = $note >= ($i - 0.5);
        echo '<span class="star' . ($on ? ' is-on' : '') . '" aria-hidden="true">★</span>';
    }
    echo '<span class="rating__text">' . e($label) . '</span></p>';
}

function plat_disponible(array $plat): bool
{
    return (int) ($plat['disponible'] ?? 0) === 1 && (int) ($plat['stock'] ?? 0) > 0;
}

function render_plat_card(array $plat): void
{
    $dispo = plat_disponible($plat);
    $stock = (int) ($plat['stock'] ?? 0);
    $href = url('plat.php?id=' . (int) $plat['id']);
    echo '<article class="dish-card">';
    echo '<a class="dish-card__media" href="' . e($href) . '">';
    echo '<img src="' . e(image_url((string) ($plat['image'] ?? ''))) . '" alt="' . e($plat['nom']) . '">';
    echo '</a>';
    echo '<div class="dish-card__body">';
    if (!empty($plat['categorie_nom'])) {
        echo '<p class="eyebrow">' . e($plat['categorie_nom']) . '</p>';
    }
    echo '<h3><a href="' . e($href) . '">' . e($plat['nom']) . '</a></h3>';
    echo '<p class="dish-card__desc">' . e($plat['description']) . '</p>';
    render_note((float) ($plat['note_moyenne'] ?? 0), (int) ($plat['nb_avis'] ?? 0));
    echo '<p class="dish-card__meta"><span class="price">' . e(format_prix($plat['prix'])) . '</span>';
    echo '<span>' . e(sprintf(COPY['calories'], (int) $plat['calories'])) . '</span></p>';
    if (!$dispo) {
        echo '<p class="badge badge--closed">' . e(COPY['unavailable']) . '</p>';
    } elseif ($stock <= STOCK_BAS) {
        echo '<p class="badge badge--warning">' . e(sprintf(COPY['low_stock'], $stock)) . '</p>';
    } else {
        echo '<p class="badge badge--open">' . e(COPY['available']) . '</p>';
    }
    echo '<form method="post" action="' . e(url('panier.php')) . '" class="dish-card__form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="add">';
    echo '<input type="hidden" name="plat_id" value="' . (int) $plat['id'] . '">';
    $retour = current_request_path();
    if ($retour === '') {
        $retour = 'index.php';
    }
    echo '<input type="hidden" name="retour" value="' . e($retour) . '">';
    echo '<button type="submit" class="btn btn--primary"' . ($dispo ? '' : ' disabled') . '>' . e(COPY['add_cart']) . '</button>';
    echo '</form></div></article>';
}

function panier_brut(): array
{
    $panier = $_SESSION['panier'] ?? [];
    return is_array($panier) ? $panier : [];
}

function panier_count(): int
{
    $total = 0;
    foreach (panier_brut() as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

function panier_lignes(): array
{
    $lignes = [];
    foreach (panier_brut() as $id => $qty) {
        $plat = plat_par_id((int) $id);
        if ($plat === null) {
            continue;
        }
        $qty = max(0, (int) $qty);
        if ($qty === 0) {
            continue;
        }
        $lignes[] = [
            'plat' => $plat,
            'quantite' => $qty,
            'sous_total' => round((float) $plat['prix'] * $qty, 2),
        ];
    }
    return $lignes;
}

function panier_total(): float
{
    $total = 0.0;
    foreach (panier_lignes() as $ligne) {
        $total += $ligne['sous_total'];
    }
    return round($total, 2);
}

function panier_ajouter(int $platId, int $qty = 1): array
{
    $plat = plat_par_id($platId);
    if ($plat === null || !plat_disponible($plat)) {
        return ['ok' => false, 'error' => COPY['cart_unavailable']];
    }
    $qty = max(1, $qty);
    $current = (int) (panier_brut()[$platId] ?? 0);
    $next = $current + $qty;
    $max = min(QTY_MAX, (int) $plat['stock']);
    if ($next > $max) {
        return ['ok' => false, 'error' => COPY['cart_stock']];
    }
    $_SESSION['panier'][$platId] = $next;
    return ['ok' => true];
}

function panier_definir(int $platId, int $qty): array
{
    $plat = plat_par_id($platId);
    if ($plat === null) {
        unset($_SESSION['panier'][$platId]);
        return ['ok' => true];
    }
    if ($qty <= 0) {
        unset($_SESSION['panier'][$platId]);
        return ['ok' => true];
    }
    $max = min(QTY_MAX, (int) $plat['stock']);
    if (!plat_disponible($plat) || $qty > $max) {
        return ['ok' => false, 'error' => COPY['cart_stock']];
    }
    $_SESSION['panier'][$platId] = $qty;
    return ['ok' => true];
}

function panier_vider(): void
{
    unset($_SESSION['panier']);
}

function creneaux_entre(string $date, string $ouverture, string $fermeture, int $pasMinutes): array
{
    $start = DateTime::createFromFormat('Y-m-d H:i:s', $date . ' ' . (strlen($ouverture) === 5 ? $ouverture . ':00' : $ouverture));
    $end = DateTime::createFromFormat('Y-m-d H:i:s', $date . ' ' . (strlen($fermeture) === 5 ? $fermeture . ':00' : $fermeture));
    if (!$start || !$end) {
        return [];
    }
    $slots = [];
    $cursor = clone $start;
    while ((clone $cursor)->modify('+' . $pasMinutes . ' minutes') <= $end) {
        $slots[] = $cursor->format('H:i');
        $cursor->modify('+' . $pasMinutes . ' minutes');
    }
    return $slots;
}

function planning_reservation(int $jours = RESERVATION_HORIZON_JOURS): array
{
    $capacite = capacite_creneau();
    $duree = duree_creneau();
    $planning = [];
    $today = new DateTime('today');
    $now = new DateTime('now');
    for ($i = 0; $i < $jours; $i++) {
        $date = (clone $today)->modify('+' . $i . ' days');
        $iso = $date->format('Y-m-d');
        $closure = fermeture_couvrant($iso);
        $services = [];
        if ($closure === null) {
            $booked = places_par_creneau($iso);
            foreach (horaires_par_jour((int) $date->format('N')) as $row) {
                if ((int) $row['ferme'] === 1) {
                    continue;
                }
                $slots = [];
                foreach (creneaux_entre($iso, (string) $row['heure_ouverture'], (string) $row['heure_fermeture'], $duree) as $label) {
                    $used = (int) ($booked[$label] ?? 0);
                    $remaining = max(0, $capacite - $used);
                    $slotStart = DateTime::createFromFormat('Y-m-d H:i', $iso . ' ' . $label);
                    $past = $slotStart instanceof DateTime && $slotStart < $now;
                    $slots[] = [
                        'value' => $label,
                        'remaining' => $remaining,
                        'full' => $remaining <= 0,
                        'past' => $past,
                    ];
                }
                if ($slots !== []) {
                    $services[$row['service']] = $slots;
                }
            }
        }
        $planning[$iso] = [
            'closed' => $closure !== null || $services === [],
            'reason' => $closure['motif'] ?? ($services === [] ? COPY['hours_closed'] : ''),
            'services' => $services,
        ];
    }
    return $planning;
}

function creneau_reservable(string $date, string $service, string $creneau, int $personnes): ?string
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !isset(SERVICES[$service])) {
        return COPY['reserve_invalid'];
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $creneau)) {
        return COPY['reserve_invalid'];
    }
    $max = places_max_reservation();
    if ($personnes < 1 || $personnes > $max) {
        return sprintf(COPY['reserve_people_invalid'], $max);
    }
    $planning = planning_reservation();
    $day = $planning[$date] ?? null;
    if ($day === null || $day['closed']) {
        return COPY['reserve_closed'];
    }
    foreach ($day['services'][$service] ?? [] as $slot) {
        if ($slot['value'] !== $creneau) {
            continue;
        }
        if ($slot['past']) {
            return COPY['reserve_invalid'];
        }
        if ($slot['full'] || $slot['remaining'] < $personnes) {
            return COPY['reserve_full'];
        }
        return null;
    }
    return COPY['reserve_invalid'];
}

function creneaux_retrait_aujourdhui(): array
{
    $today = (new DateTime('today'))->format('Y-m-d');
    if (fermeture_couvrant($today) !== null) {
        return [];
    }
    $now = new DateTime('now');
    $slots = [];
    foreach (horaires_par_jour((int) $now->format('N')) as $row) {
        if ((int) $row['ferme'] === 1) {
            continue;
        }
        foreach (creneaux_entre($today, (string) $row['heure_ouverture'], (string) $row['heure_fermeture'], RETRAIT_PAS_MINUTES) as $label) {
            $slotStart = DateTime::createFromFormat('Y-m-d H:i', $today . ' ' . $label);
            if ($slotStart instanceof DateTime && $slotStart >= $now) {
                $slots[] = $label;
            }
        }
    }
    return array_values(array_unique($slots));
}

function mot_de_passe_valide(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password) === 1
        && preg_match('/\d/', $password) === 1;
}

function upload_plat_image(array $file): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'nofile'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => COPY['upload_error']];
    }
    if ((int) ($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => COPY['upload_size']];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => COPY['upload_error']];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($map[$mime])) {
        return ['ok' => false, 'error' => COPY['upload_type']];
    }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if ($ext === 'jpeg') {
        $ext = 'jpg';
    }
    if ($ext !== $map[$mime]) {
        return ['ok' => false, 'error' => COPY['upload_type']];
    }
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'plats';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => COPY['upload_error']];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $name)) {
        return ['ok' => false, 'error' => COPY['upload_error']];
    }
    return ['ok' => true, 'path' => UPLOAD_RELATIVE_DIR . '/' . $name];
}

function supprimer_image_locale(string $path): void
{
    if (!preg_match('#^uploads/plats/[A-Za-z0-9._-]+$#', $path)) {
        return;
    }
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($full)) {
        unlink($full);
    }
}

function serie_revenus(int $jours = 7): array
{
    $map = [];
    foreach (revenus_recents($jours) as $row) {
        $map[(string) $row['jour']] = (float) $row['chiffre'];
    }
    $serie = [];
    for ($i = $jours - 1; $i >= 0; $i--) {
        $date = (new DateTime('today'))->modify('-' . $i . ' days')->format('Y-m-d');
        $serie[] = ['jour' => $date, 'chiffre' => $map[$date] ?? 0.0];
    }
    return $serie;
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function render_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    echo '<div class="alert alert--error" role="alert"><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}
