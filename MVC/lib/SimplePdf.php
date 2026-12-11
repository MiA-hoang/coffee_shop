<?php
// Bộ tạo PDF tối giản bằng PHP thuần (không cần Composer / thư viện ngoài).
// Nhúng font TrueType (.ttf) để hiển thị đúng tiếng Việt có dấu.

class TtfFont {
    public $name;
    public $data;
    public $unitsPerEm = 1000;
    public $ascent = 800;
    public $descent = -200;
    public $bbox = [0, 0, 1000, 1000];
    public $used = []; // gid => unicode (để tạo bảng /W và ToUnicode)
    private $numGlyphs = 0;
    private $numHMetrics = 0;
    private $hmtxOffset = 0;
    private $tables = [];
    private $segments = null; // cmap format 4
    private $groups = null;   // cmap format 12

    public function __construct($path) {
        if (!is_file($path) || !is_readable($path)) throw new RuntimeException('Không tìm thấy font: ' . basename($path));
        $this->data = file_get_contents($path);
        if (substr($this->data, 0, 4) !== "\x00\x01\x00\x00") throw new RuntimeException('Font phải là TrueType (.ttf): ' . basename($path));
        $this->name = preg_replace('/[^A-Za-z0-9-]/', '', pathinfo($path, PATHINFO_FILENAME));
        $numTables = $this->u16(4);
        for ($i = 0; $i < $numTables; $i++) {
            $rec = 12 + $i * 16;
            $this->tables[substr($this->data, $rec, 4)] = [$this->u32($rec + 8), $this->u32($rec + 12)];
        }
        foreach (['head', 'hhea', 'hmtx', 'maxp', 'cmap'] as $t) {
            if (!isset($this->tables[$t])) throw new RuntimeException('Font thiếu bảng ' . $t);
        }
        $head = $this->tables['head'][0];
        $this->unitsPerEm = max(1, $this->u16($head + 18));
        $this->bbox = [$this->s16($head + 36), $this->s16($head + 38), $this->s16($head + 40), $this->s16($head + 42)];
        $hhea = $this->tables['hhea'][0];
        $this->ascent = $this->s16($hhea + 4);
        $this->descent = $this->s16($hhea + 6);
        $this->numHMetrics = max(1, $this->u16($hhea + 34));
        $this->hmtxOffset = $this->tables['hmtx'][0];
        $this->numGlyphs = $this->u16($this->tables['maxp'][0] + 4);
        $this->parseCmap();
    }

    private function u16($o) { return (ord($this->data[$o]) << 8) | ord($this->data[$o + 1]); }
    private function s16($o) { $v = $this->u16($o); return $v >= 0x8000 ? $v - 0x10000 : $v; }
    private function u32($o) { return ($this->u16($o) << 16) | $this->u16($o + 2); }

    private function parseCmap() {
        $base = $this->tables['cmap'][0];
        $n = $this->u16($base + 2);
        $best = null;
        $bestScore = -1;
        for ($i = 0; $i < $n; $i++) {
            $p = $this->u16($base + 4 + $i * 8);
            $e = $this->u16($base + 6 + $i * 8);
            $off = $base + $this->u32($base + 8 + $i * 8);
            $fmt = $this->u16($off);
            $score = -1;
            if ($p === 3 && $e === 10 && $fmt === 12) $score = 4;
            elseif ($p === 3 && $e === 1 && $fmt === 4) $score = 3;
            elseif ($p === 0 && $fmt === 12) $score = 2;
            elseif ($p === 0 && $fmt === 4) $score = 1;
            if ($score > $bestScore) { $bestScore = $score; $best = [$off, $fmt]; }
        }
        if (!$best) throw new RuntimeException('Font không có bảng cmap Unicode.');
        list($off, $fmt) = $best;
        if ($fmt === 12) {
            $ng = $this->u32($off + 12);
            $this->groups = [];
            for ($g = 0; $g < $ng; $g++) {
                $o = $off + 16 + $g * 12;
                $this->groups[] = [$this->u32($o), $this->u32($o + 4), $this->u32($o + 8)];
            }
        } else {
            $sc = $this->u16($off + 6) / 2;
            $endO = $off + 14;
            $startO = $endO + $sc * 2 + 2;
            $deltaO = $startO + $sc * 2;
            $rangeO = $deltaO + $sc * 2;
            $this->segments = [];
            for ($s = 0; $s < $sc; $s++) {
                $this->segments[] = [
                    $this->u16($endO + $s * 2), $this->u16($startO + $s * 2),
                    $this->u16($deltaO + $s * 2), $this->u16($rangeO + $s * 2), $rangeO + $s * 2,
                ];
            }
        }
    }

    public function glyph($cp) {
        if ($this->groups !== null) {
            foreach ($this->groups as $g) {
                if ($cp >= $g[0] && $cp <= $g[1]) return $g[2] + ($cp - $g[0]);
            }
            return 0;
        }
        foreach ($this->segments as $s) {
            if ($cp > $s[0]) continue;
            if ($cp < $s[1]) return 0;
            if ($s[3] === 0) return ($cp + $s[2]) & 0xFFFF;
            $gid = $this->u16($s[4] + $s[3] + 2 * ($cp - $s[1]));
            return $gid === 0 ? 0 : (($gid + $s[2]) & 0xFFFF);
        }
        return 0;
    }

    // Độ rộng 1 glyph theo đơn vị 1/1000 em.
    public function glyphWidth($gid) {
        $i = $gid < $this->numHMetrics ? $gid : $this->numHMetrics - 1;
        return (int)round($this->u16($this->hmtxOffset + 4 * $i) * 1000 / $this->unitsPerEm);
    }

    public function codepoints($str) {
        $out = [];
        foreach (preg_split('//u', (string)$str, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $cp = 0;
            $b = array_values(unpack('C*', $ch));
            $len = count($b);
            if ($len === 1) $cp = $b[0];
            elseif ($len === 2) $cp = (($b[0] & 0x1F) << 6) | ($b[1] & 0x3F);
            elseif ($len === 3) $cp = (($b[0] & 0x0F) << 12) | (($b[1] & 0x3F) << 6) | ($b[2] & 0x3F);
            else $cp = (($b[0] & 0x07) << 18) | (($b[1] & 0x3F) << 12) | (($b[2] & 0x3F) << 6) | ($b[3] & 0x3F);
            $out[] = $cp;
        }
        return $out;
    }

    // Chiều rộng chuỗi (pt) ở cỡ chữ $size.
    public function width($str, $size) {
        $w = 0;
        foreach ($this->codepoints($str) as $cp) $w += $this->glyphWidth($this->glyph($cp));
        return $w * $size / 1000;
    }

    // Chuỗi hex glyph-id cho toán tử Tj (Identity-H, 2 byte/glyph) và ghi nhận glyph đã dùng.
    public function encode($str) {
        $hex = '';
        foreach ($this->codepoints($str) as $cp) {
            $gid = $this->glyph($cp);
            if ($gid === 0 && $cp !== 0x20) { $cp = 0x3F; $gid = $this->glyph($cp); }
            $this->used[$gid] = $cp;
            $hex .= sprintf('%04X', $gid);
        }
        return '<' . $hex . '>';
    }
}

class SimplePdf {
    const W = 595.28;
    const H = 841.89;
    private $fonts = [];
    private $pages = [];
    private $cur = -1;
    private $fontKey = 'F1';
    private $fontSize = 10;
    private $title = '';

    public function __construct(array $fontFiles, $title = '') {
        $i = 1;
        foreach ($fontFiles as $key => $path) { $this->fonts[$key] = new TtfFont($path); $i++; }
        $this->fontKey = array_keys($this->fonts)[0];
        $this->title = $title;
    }

    public function addPage() { $this->pages[] = ''; $this->cur = count($this->pages) - 1; }
    public function pageCount() { return count($this->pages); }
    public function setPage($i) { $this->cur = $i; }
    public function font($key, $size) { $this->fontKey = $key; $this->fontSize = $size; }
    public function width($str) { return $this->fonts[$this->fontKey]->width($str, $this->fontSize); }
    private function n($v) { return rtrim(rtrim(sprintf('%.2F', $v), '0'), '.'); }
    private function emit($s) { $this->pages[$this->cur] .= $s . "\n"; }

    public function textColor($r, $g, $b) { $this->emit(sprintf('%s %s %s rg', $this->n($r), $this->n($g), $this->n($b))); }
    public function fillColor($r, $g, $b) { $this->textColor($r, $g, $b); }
    public function strokeColor($r, $g, $b) { $this->emit(sprintf('%s %s %s RG', $this->n($r), $this->n($g), $this->n($b))); }

    // Tọa độ y tính từ mép TRÊN của trang; $y là đường cơ sở của chữ.
    public function text($x, $y, $str) {
        $f = $this->fonts[$this->fontKey];
        $this->emit(sprintf('BT /%s %s Tf %s %s Td %s Tj ET', $this->fontKey, $this->n($this->fontSize), $this->n($x), $this->n(self::H - $y), $f->encode($str)));
    }
    public function textRight($xRight, $y, $str) { $this->text($xRight - $this->width($str), $y, $str); }
    public function textCenter($xCenter, $y, $str) { $this->text($xCenter - $this->width($str) / 2, $y, $str); }

    public function line($x1, $y1, $x2, $y2, $w = 0.5) {
        $this->emit(sprintf('%s w %s %s m %s %s l S', $this->n($w), $this->n($x1), $this->n(self::H - $y1), $this->n($x2), $this->n(self::H - $y2)));
    }
    public function rect($x, $y, $w, $h, $fill = true, $stroke = false) {
        $op = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->emit(sprintf('%s %s %s %s re %s', $this->n($x), $this->n(self::H - $y - $h), $this->n($w), $this->n($h), $op));
    }

    // Ngắt dòng theo chiều rộng tối đa (pt).
    public function wrap($str, $maxWidth) {
        $lines = [];
        foreach (preg_split('/\R/u', (string)$str) as $para) {
            $cur = '';
            foreach (preg_split('/\s+/u', trim($para), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $try = $cur === '' ? $word : $cur . ' ' . $word;
                if ($this->width($try) <= $maxWidth) { $cur = $try; continue; }
                if ($cur !== '') { $lines[] = $cur; $cur = ''; }
                while ($this->width($word) > $maxWidth) { // từ quá dài: cắt theo ký tự
                    $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY);
                    $piece = '';
                    foreach ($chars as $k => $ch) {
                        if ($this->width($piece . $ch) > $maxWidth && $piece !== '') break;
                        $piece .= $ch;
                    }
                    $lines[] = $piece;
                    $word = implode('', array_slice($chars, mb_strlen($piece, 'UTF-8')));
                }
                $cur = $word;
            }
            $lines[] = $cur;
        }
        return $lines ?: [''];
    }

    private function stream($dict, $data, $extra = '') {
        if (function_exists('gzcompress')) { $data = gzcompress($data, 6); $dict .= ' /Filter /FlateDecode'; }
        return '<< ' . $dict . $extra . ' /Length ' . strlen($data) . " >>\nstream\n" . $data . "\nendstream";
    }

    public function output() {
        if (!$this->pages) $this->addPage();
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $n = 3;
        $fontRefs = [];
        $fontObjs = [];
        foreach ($this->fonts as $key => $f) {
            $type0 = $n; $cid = $n + 1; $desc = $n + 2; $file = $n + 3; $tou = $n + 4; $n += 5;
            $fontRefs[$key] = $type0;
            $sc = 1000 / $f->unitsPerEm;
            ksort($f->used);
            $w = '';
            foreach ($f->used as $gid => $cp) $w .= $gid . ' [' . $f->glyphWidth($gid) . '] ';
            $objs[$type0] = '<< /Type /Font /Subtype /Type0 /BaseFont /' . $f->name . ' /Encoding /Identity-H /DescendantFonts [' . $cid . ' 0 R] /ToUnicode ' . $tou . ' 0 R >>';
            $objs[$cid] = '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $f->name . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor ' . $desc . ' 0 R /DW 1000 /W [' . $w . '] /CIDToGIDMap /Identity >>';
            $objs[$desc] = sprintf('<< /Type /FontDescriptor /FontName /%s /Flags 32 /FontBBox [%d %d %d %d] /ItalicAngle 0 /Ascent %d /Descent %d /CapHeight %d /StemV 80 /FontFile2 %d 0 R >>',
                $f->name, $f->bbox[0] * $sc, $f->bbox[1] * $sc, $f->bbox[2] * $sc, $f->bbox[3] * $sc, $f->ascent * $sc, $f->descent * $sc, $f->ascent * $sc * 0.7, $file);
            $objs[$file] = $this->stream('/Length1 ' . strlen($f->data), $f->data);
            $bf = '';
            $i = 0; $chunk = '';
            foreach ($f->used as $gid => $cp) {
                $chunk .= sprintf("<%04X> <%04X>\n", $gid, $cp > 0xFFFF ? 0xFFFD : $cp);
                if (++$i % 100 === 0) { $bf .= "100 beginbfchar\n" . $chunk . "endbfchar\n"; $chunk = ''; }
            }
            if ($chunk !== '') $bf .= ($i % 100) . " beginbfchar\n" . $chunk . "endbfchar\n";
            $cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n" . $bf . "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
            $objs[$tou] = $this->stream('', $cmap);
        }
        $res = '';
        foreach ($fontRefs as $key => $ref) $res .= '/' . $key . ' ' . $ref . ' 0 R ';
        $kids = [];
        foreach ($this->pages as $content) {
            $pg = $n; $ct = $n + 1; $n += 2;
            $kids[] = $pg . ' 0 R';
            $objs[$pg] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << %s>> >> /Contents %d 0 R >>', self::W, self::H, $res, $ct);
            $objs[$ct] = $this->stream('', $content);
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $info = $n;
        $title = bin2hex("\xFE\xFF" . mb_convert_encoding($this->title, 'UTF-16BE', 'UTF-8'));
        $objs[$info] = '<< /Title <' . $title . '> /Producer (Nau Coffee) >>';
        ksort($objs);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objs)) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R /Info $info 0 R >>\nstartxref\n$xref\n%%EOF";
        return $pdf;
    }
}
