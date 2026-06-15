<?php
$src = $argv[1];
$dest = $argv[2];

if (!file_exists(dirname($dest))) {
    mkdir(dirname($dest), 0777, true);
}

$img = imagecreatefrompng($src);
if (!$img) {
    die("Failed to load image\n");
}

$w = imagesx($img);
$h = imagesy($img);

$out = imagecreatetruecolor($w, $h);
imagealphablending($out, false);
imagesavealpha($out, true);

for ($x = 0; $x < $w; $x++) {
    for ($y = 0; $y < $h; $y++) {
        $rgb = imagecolorat($img, $x, $y);
        $colors = imagecolorsforindex($img, $rgb);
        $r = $colors['red'];
        $g = $colors['green'];
        $b = $colors['blue'];
        
        // Calculate lightness
        $lightness = ($r + $g + $b) / 3;
        
        // If it's very close to white, make it transparent
        if ($lightness > 245) {
            $alpha = 127; // fully transparent in GD
        } elseif ($lightness > 200) {
            // Smooth transition for anti-aliased edges
            $alpha = (int)(($lightness - 200) / 45 * 127);
        } else {
            $alpha = 0; // fully opaque
        }
        
        $color = imagecolorallocatealpha($out, $r, $g, $b, $alpha);
        imagesetpixel($out, $x, $y, $color);
    }
}

imagepng($out, $dest);
imagedestroy($img);
imagedestroy($out);
echo "Done\n";
