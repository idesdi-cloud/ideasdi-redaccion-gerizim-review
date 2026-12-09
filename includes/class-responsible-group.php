<?php
if (!defined('ABSPATH')) { exit; }

/** Versioned, manually reviewed Radar collaboration projection. No I/O. */
final class IDG_Responsible_Group {
    public const VERSION = 'radar-gerizim-responsibles/1';
    private static function normal(string $s): string {
        $s = function_exists('remove_accents') ? remove_accents($s) : $s;
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($s)));
    }
    private static function valid_name($s): bool {
        return is_string($s) && $s !== '' && trim($s) === $s && mb_strlen($s) <= 120
            && preg_match('/^[\p{L}\p{N}][\p{L}\p{N}\p{M} .&’_+()\/-]*$/u', $s) === 1;
    }
    private static function url($u): bool {
        return is_string($u) && strlen($u) <= 2048 && filter_var($u, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($u, PHP_URL_SCHEME)), ['http','https'], true)
            && parse_url($u, PHP_URL_USER) === null && parse_url($u, PHP_URL_PASS) === null
            && !in_array(strtolower((string) parse_url($u, PHP_URL_HOST)), ['ideasdi.com','www.ideasdi.com','localhost'], true);
    }
    private static function exact_keys(array $a, array $keys): bool {
        $actual = array_keys($a); sort($actual); sort($keys); return $actual === $keys;
    }
    public static function validate($g, $entity, $scalar, $source): ?array {
        if (!is_array($g) || !self::exact_keys($g,['version','responsables','enlace_editorial']) || ($g['version'] ?? '') !== self::VERSION
            || !is_array($g['responsables']) || count($g['responsables']) < 2 || count($g['responsables']) > 8
            || array_values($g['responsables']) !== $g['responsables'] || !is_array($g['enlace_editorial'])
            || !self::exact_keys($g['enlace_editorial'],['nombre','url']) || !is_string($entity)
            || !self::url($scalar) || $scalar === $source || $g['enlace_editorial']['url'] !== $scalar) return null;
        $roles = ['creator','designer','developer','architect','manufacturer','organizer','project_owner','collaborator','studio'];
        $names = []; $hits = 0;
        foreach ($g['responsables'] as $m) {
            if (!is_array($m) || !self::exact_keys($m,['nombre','roles','url_oficial','estado_url']) || !self::valid_name($m['nombre'])
                || !is_array($m['roles']) || count($m['roles']) < 1 || count($m['roles']) > 3 || array_values($m['roles']) !== $m['roles']) return null;
            foreach ($m['roles'] as $role) if (!is_string($role) || !in_array($role,$roles,true)) return null;
            $key = self::normal($m['nombre']);
            if ($key === '' || in_array($key,$names,true)) return null;
            $names[] = $key;
            if ($m['estado_url'] === 'pendiente') { if ($m['url_oficial'] !== null) return null; }
            elseif ($m['estado_url'] === 'documentada') { if (!self::url($m['url_oficial'])) return null; }
            else return null;
            if ($m['url_oficial'] === $scalar) {
                if ($m['nombre'] !== $g['enlace_editorial']['nombre']) return null;
                $hits++;
            }
        }
        if ($hits !== 1 || self::normal($entity) !== implode(' y ', $names)) return null;
        return $g;
    }
    public static function from_brief(array $b): ?array {
        return self::validate($b['responsabilidad_compartida'] ?? null,$b['responsable'] ?? null,$b['responsable_url'] ?? null,$b['fuente_oficial'] ?? null);
    }
    public static function from_workflow(array $w): ?array {
        $g=self::validate($w['radar_responsibility_group'] ?? null,$w['entity'] ?? null,$w['responsible_official_url'] ?? null,$w['source_information_url'] ?? null);
        if (!$g) return null;
        $canonical=$w['canonical_context']['responsible_official_url'] ?? '';
        return $canonical !== '' && $canonical !== $g['enlace_editorial']['url'] ? null : $g;
    }
    public static function link_entity(array $w): string {
        if (!array_key_exists('radar_responsibility_group',$w)) return (string) ($w['entity'] ?? '');
        return (string) (self::from_workflow($w)['enlace_editorial']['nombre'] ?? '');
    }
    public static function anchor_allowed(array $w,string $anchor): bool {
        if (!array_key_exists('radar_responsibility_group',$w)) return true;
        $g=self::from_workflow($w); if (!$g) return false;
        $hay=' '.self::normal($anchor).' ';
        $selected=$g['enlace_editorial']['nombre'];
        if (!str_contains($hay,' '.self::normal($selected).' ')) return false;
        foreach ($g['responsables'] as $m) if ($m['nombre']!==$selected && str_contains($hay,' '.self::normal($m['nombre']).' ')) return false;
        return true;
    }
}
