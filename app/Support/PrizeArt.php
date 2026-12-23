<?php

namespace App\Support;

use App\Models\Prize;

/**
 * Stand-in prize pictures, used until an admin uploads a real one.
 *
 * The picture follows the prize's own name ("RM20 Voucher" gets a voucher that
 * says RM20), so new prizes get suitable art without touching code.
 */
class PrizeArt
{
    public const STYLE_VOUCHER = 'voucher';

    public const STYLE_COFFEE = 'coffee';

    /**
     * Montserrat Italic (SIL Open Font License), as [advance, path] at 1000
     * units per em. Drawn as shapes because an SVG used as an image cannot load
     * web fonts, and the amount must look the same on every phone and TV.
     */
    private const GLYPHS = [
        'R' => [743, 'M9 0 149 -700H456Q592 -700 667 -640Q742 -581 742 -473Q742 -385 699 -320Q656 -254 577 -218Q499 -181 392 -181H165L281 -273L226 0ZM443 0 299 -255H523L669 0ZM275 -247 199 -347H402Q459 -347 491 -374Q522 -402 522 -452Q522 -494 496 -512Q470 -531 423 -531H237L352 -633Z'],
        'M' => [954, 'M9 0 149 -700H326L516 -233L422 -233L789 -700H974L836 0H637L715 -400L748 -401L489 -66H393L250 -402L287 -399L208 0Z'],
        '0' => [688, 'M305 15Q224 15 164 -17Q104 -50 71 -110Q39 -171 39 -257Q39 -355 66 -438Q94 -522 144 -584Q194 -646 263 -681Q332 -715 414 -715Q495 -715 555 -683Q615 -651 647 -590Q680 -529 680 -443Q680 -345 653 -262Q625 -178 575 -116Q525 -54 456 -19Q387 15 305 15ZM327 -161Q362 -161 387 -189Q413 -217 430 -261Q447 -305 455 -352Q463 -399 463 -438Q463 -494 444 -517Q424 -539 392 -539Q358 -539 332 -511Q306 -483 289 -439Q272 -395 264 -348Q256 -301 256 -262Q256 -206 276 -183Q296 -161 327 -161Z'],
        '1' => [411, 'M76 0 200 -620 275 -534H57L91 -700H433L293 0Z'],
        '2' => [603, 'M-25 0 2 -135 301 -366Q335 -393 354 -412Q373 -432 380 -449Q388 -467 388 -485Q388 -511 368 -526Q348 -542 314 -542Q280 -542 249 -524Q218 -507 193 -474L48 -566Q90 -634 169 -674Q248 -715 347 -715Q424 -715 484 -689Q543 -664 577 -620Q611 -575 611 -518Q611 -476 596 -436Q580 -397 544 -356Q508 -316 446 -268L218 -94L190 -170H562L527 0Z'],
        '3' => [608, 'M225 15Q149 15 81 -4Q12 -23 -42 -60L58 -212Q97 -186 145 -172Q193 -158 240 -158Q277 -158 302 -166Q327 -175 340 -191Q353 -207 353 -229Q353 -254 333 -267Q313 -279 272 -279H181L208 -414L426 -608L437 -534H83L116 -700H630L603 -565L384 -372L287 -430H335Q408 -430 461 -407Q514 -384 543 -342Q572 -300 572 -243Q572 -169 527 -111Q482 -52 403 -19Q325 15 225 15Z'],
        '4' => [706, 'M-4 -127 24 -266 408 -700H639L265 -266L161 -297H706L672 -127ZM337 0 362 -127 407 -297 429 -410H630L548 0Z'],
        '5' => [613, 'M237 15Q162 15 93 -4Q24 -23 -29 -60L70 -212Q110 -186 158 -172Q206 -158 252 -158Q307 -158 336 -177Q366 -195 366 -228Q366 -254 343 -269Q321 -283 266 -283H59L177 -700H633L599 -534H220L350 -628L273 -355L182 -449H323Q450 -449 517 -399Q584 -349 584 -253Q584 -170 539 -110Q494 -50 415 -17Q337 15 237 15Z'],
        '6' => [655, 'M332 15Q246 15 179 -17Q112 -49 74 -112Q36 -176 36 -270Q36 -330 53 -393Q69 -456 103 -514Q137 -572 190 -617Q242 -662 314 -689Q387 -715 480 -715Q543 -715 600 -701Q658 -687 693 -662L595 -511Q567 -530 535 -538Q504 -545 467 -545Q431 -545 402 -536Q372 -527 349 -511Q327 -494 310 -472Q294 -449 283 -421Q272 -393 267 -361Q264 -344 263 -329Q262 -315 261 -300L213 -328Q236 -369 265 -396Q294 -423 330 -436Q367 -449 412 -449Q469 -449 520 -426Q570 -403 601 -358Q633 -313 633 -247Q633 -168 594 -109Q555 -50 487 -17Q420 15 332 15ZM331 -137Q368 -137 394 -161Q420 -185 420 -226Q420 -259 399 -278Q378 -297 342 -297Q316 -297 296 -286Q276 -276 264 -256Q252 -237 252 -211Q252 -190 261 -174Q270 -157 288 -147Q306 -137 331 -137Z'],
        '7' => [638, 'M80 0 465 -622 512 -530H168L275 -629L234 -425H53L108 -700H697L670 -565L324 0Z'],
        '8' => [673, 'M314 15Q224 15 157 -10Q90 -35 52 -81Q14 -127 14 -188Q14 -262 56 -313Q97 -365 168 -391Q240 -418 331 -418Q420 -418 488 -394Q555 -371 593 -327Q632 -284 632 -223Q632 -149 591 -96Q550 -42 479 -14Q407 15 314 15ZM317 -134Q359 -134 386 -157Q414 -180 414 -221Q414 -255 390 -275Q367 -294 328 -294Q286 -294 259 -271Q232 -248 232 -207Q232 -173 256 -154Q280 -134 317 -134ZM375 -312Q294 -312 232 -334Q169 -356 133 -397Q98 -437 98 -493Q98 -563 135 -612Q173 -662 239 -688Q305 -715 390 -715Q472 -715 535 -691Q597 -668 632 -626Q666 -584 666 -527Q666 -458 629 -410Q591 -362 525 -337Q459 -312 375 -312ZM378 -432Q411 -432 431 -452Q452 -472 452 -506Q452 -535 434 -551Q416 -566 387 -566Q355 -566 334 -547Q313 -527 313 -492Q313 -464 331 -448Q349 -432 378 -432Z'],
        '9' => [655, 'M355 -715Q441 -715 508 -683Q574 -651 612 -588Q650 -524 650 -430Q650 -370 634 -307Q618 -244 584 -186Q549 -128 497 -83Q444 -38 372 -11Q301 15 207 15Q144 15 86 1Q28 -13 -7 -38L92 -189Q120 -170 151 -162Q183 -155 219 -155Q255 -155 285 -164Q314 -173 337 -189Q360 -206 376 -228Q393 -251 403 -279Q414 -307 419 -339Q422 -356 423 -371Q424 -385 425 -400L474 -372Q452 -331 423 -304Q394 -277 359 -264Q323 -251 282 -251Q222 -251 170 -274Q117 -297 86 -342Q54 -387 54 -453Q54 -533 92 -592Q131 -650 199 -683Q268 -715 355 -715ZM356 -563Q319 -563 293 -539Q266 -516 266 -474Q266 -441 287 -422Q308 -403 344 -403Q370 -403 390 -414Q411 -424 422 -444Q434 -464 434 -489Q434 -510 425 -526Q416 -543 399 -553Q382 -563 356 -563Z'],
    ];

    public static function url(Prize $prize): string
    {
        $name = (string) $prize->name;

        if (preg_match('/\bRM\s?(\d{1,4})\b/i', $name, $match)) {
            return route('prize-art.voucher', [
                'style' => preg_match('/zus|coffee/i', $name) ? self::STYLE_COFFEE : self::STYLE_VOUCHER,
                'amount' => (int) $match[1],
            ]);
        }

        return asset('img/prizes/'.match (true) {
            (bool) preg_match('/key\s?cap/i', $name) => 'keycaps',
            (bool) preg_match('/\b(bag|tote)s?\b/i', $name) => 'bag',
            default => 'gift',
        }.'.svg');
    }

    public static function voucher(string $style, int $amount): string
    {
        return $style === self::STYLE_COFFEE ? self::coffeeVoucher($amount) : self::cashVoucher($amount);
    }

    private static function cashVoucher(int $amount): string
    {
        $text = self::amount($amount, x: 152, baseline: 188, width: 306, height: 122, currency: '#12357a', digits: '#d9151d');

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="480" height="280" viewBox="0 0 480 280"><defs><linearGradient id="a" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#dbe3f1"/></linearGradient><linearGradient id="b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1f5fc4"/><stop offset="1" stop-color="#0c2a66"/></linearGradient></defs><rect x="10" y="26" width="460" height="246" rx="26" fill="#020611" opacity=".4"/><path d="M36 10h408a26 26 0 0 1 26 26v80a22 22 0 0 0 0 44v74a26 26 0 0 1-26 26H36a26 26 0 0 1-26-26v-74a22 22 0 0 0 0-44V36a26 26 0 0 1 26-26Z" fill="url(#a)"/><path d="M36 10h92v250H36a26 26 0 0 1-26-26v-74a22 22 0 0 0 0-44V36a26 26 0 0 1 26-26Z" fill="url(#b)"/><path d="M128 22v230" stroke="#8fa3c9" stroke-width="4" stroke-dasharray="9 9"/><g fill="none" stroke="#fff" stroke-width="8" stroke-linejoin="round" stroke-linecap="round"><path d="M50 134h56v40H50ZM44 116h68v18H44ZM78 116v58"/><path d="M78 116c-20 0-30-8-26-18s20-6 26 18c6-24 22-28 26-18s-6 18-26 18"/></g>{$text}<rect x="168" y="216" width="260" height="9" rx="4.500" fill="#12357a" opacity=".22"/></svg>
            SVG;
    }

    private static function coffeeVoucher(int $amount): string
    {
        $text = self::amount($amount, x: 196, baseline: 162, width: 258, height: 100, currency: '#ffffff', digits: '#ffffff');

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="480" height="280" viewBox="0 0 480 280"><defs><linearGradient id="a" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2f7cf0"/><stop offset="1" stop-color="#0a2f86"/></linearGradient><linearGradient id="c" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#c9d8f2"/></linearGradient></defs><rect x="10" y="26" width="460" height="246" rx="26" fill="#020611" opacity=".4"/><rect x="10" y="10" width="460" height="250" rx="26" fill="url(#a)"/><circle cx="108" cy="140" r="86" fill="#fff" opacity=".12"/><path d="M112 74 126 24l20-6" fill="none" stroke="#ffce6b" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><path d="M62 92h92l-12 124a12 12 0 0 1-12 11H86a12 12 0 0 1-12-11Z" fill="url(#c)"/><path d="M66 128h84l-6 58H72Z" fill="#0c3aa0"/><path d="M95 140h26v14a13 13 0 0 1-26 0Zm26 3h6a6 6 0 0 1 0 12h-6M92 174h34" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/><rect x="54" y="74" width="108" height="20" rx="9" fill="#fff"/>{$text}<rect x="204" y="190" width="236" height="40" rx="10" fill="#fff" opacity=".94"/><rect x="222" y="206" width="200" height="8" rx="4" fill="#0c3aa0" opacity=".45"/></svg>
            SVG;
    }

    /** "RM20", scaled to fit a box, with a smaller RM like the printed vouchers. */
    private static function amount(int $amount, float $x, float $baseline, float $width, float $height, string $currency, string $digits): string
    {
        $ratio = 0.68;
        $advance = fn (string $text): int => array_sum(array_map(fn (string $c) => self::GLYPHS[$c][0], str_split($text)));

        $units = $advance('RM') * $ratio + $advance((string) $amount);
        $size = min($width / $units, $height / 700);
        $cursor = $x + ($width - $units * $size) / 2;

        $svg = '';
        foreach ([['RM', $size * $ratio, $currency], [(string) $amount, $size, $digits]] as [$text, $scale, $color]) {
            foreach (str_split($text) as $char) {
                [$glyphAdvance, $path] = self::GLYPHS[$char];
                $svg .= sprintf('<path fill="%s" transform="translate(%.2F %.2F) scale(%.4F)" d="%s"/>', $color, $cursor, $baseline, $scale, $path);
                $cursor += $glyphAdvance * $scale;
            }
        }

        return $svg;
    }
}
