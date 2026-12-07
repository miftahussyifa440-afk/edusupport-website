<?php
/**
 * Pengubah teks sederhana → HTML untuk isi artikel & halaman.
 * Mendukung: ## Subjudul, ### Subjudul kecil, **tebal**, *miring*, - daftar,
 * 1. daftar bernomor, [teks](link), ![keterangan](gambar), > kutipan.
 * Semua HTML yang diketik admin di-escape, jadi aman.
 */
function markdown(string $text): string
{
    $lines = preg_split('/\r\n|\r|\n/', $text);
    $html = '';
    $para = [];
    $list = null; // 'ul' | 'ol'
    $items = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) {
            $html .= '<p>' . implode('<br>', array_map('md_inline', $para)) . '</p>';
            $para = [];
        }
    };
    $flushList = function () use (&$list, &$items, &$html) {
        if ($list) {
            $html .= '<' . $list . '>';
            foreach ($items as $it) {
                $html .= '<li>' . md_inline($it) . '</li>';
            }
            $html .= '</' . $list . '>';
            $list = null;
            $items = [];
        }
    };

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '') {
            $flushPara();
            $flushList();
            continue;
        }
        if (preg_match('/^(#{2,4})\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $flushList();
            $lvl = strlen($m[1]);
            $html .= '<h' . $lvl . '>' . md_inline($m[2]) . '</h' . $lvl . '>';
            continue;
        }
        if (preg_match('/^#\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $flushList();
            $html .= '<h2>' . md_inline($m[1]) . '</h2>';
            continue;
        }
        if (preg_match('/^[-*•]\s+(.+)$/', $trim, $m)) {
            $flushPara();
            if ($list !== 'ul') {
                $flushList();
                $list = 'ul';
            }
            $items[] = $m[1];
            continue;
        }
        if (preg_match('/^\d+[.)]\s+(.+)$/', $trim, $m)) {
            $flushPara();
            if ($list !== 'ol') {
                $flushList();
                $list = 'ol';
            }
            $items[] = $m[1];
            continue;
        }
        if (preg_match('/^>\s?(.*)$/', $trim, $m)) {
            $flushPara();
            $flushList();
            $html .= '<blockquote>' . md_inline($m[1]) . '</blockquote>';
            continue;
        }
        if (preg_match('/^!\[([^\]]*)\]\(([^)\s]+)\)$/', $trim, $m)) {
            $flushPara();
            $flushList();
            $src = md_safe_url($m[2]);
            if ($src !== '') {
                $html .= '<figure><img src="' . e($src) . '" alt="' . e($m[1]) . '" loading="lazy">'
                    . ($m[1] !== '' ? '<figcaption>' . e($m[1]) . '</figcaption>' : '') . '</figure>';
            }
            continue;
        }
        $flushList();
        $para[] = $trim;
    }
    $flushPara();
    $flushList();
    return $html;
}

function md_safe_url(string $u): string
{
    $u = trim($u);
    if (preg_match('~^(https?://|mailto:|tel:)~i', $u)) {
        return $u;
    }
    if (strpos($u, '/') === 0 && strpos($u, '//') !== 0) {
        return BASE . $u;
    }
    if (preg_match('~^uploads/~', $u)) {
        return url($u);
    }
    return '';
}

function md_inline(string $s): string
{
    $s = e($s);
    // Gambar di tengah kalimat
    $s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
        $src = md_safe_url(html_entity_decode($m[2], ENT_QUOTES));
        return $src === '' ? '' : '<img src="' . e($src) . '" alt="' . $m[1] . '" loading="lazy">';
    }, $s);
    // Tautan
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $href = md_safe_url(html_entity_decode($m[2], ENT_QUOTES));
        if ($href === '') {
            return $m[1];
        }
        $ext = preg_match('~^https?://~i', $href) && strpos($href, $_SERVER['HTTP_HOST'] ?? '#') === false;
        return '<a href="' . e($href) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . '>' . $m[1] . '</a>';
    }, $s);
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/', '<em>$1</em>', $s);
    return $s;
}
