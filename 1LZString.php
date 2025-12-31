<?php
/**
 * LZString.php - Versi tanpa namespace, siap pakai
 * Catatan:
 * - JANGAN melakukan base64/base64-url decode di sini.
 * - Hasil stringDecrypt() dari BPJS sudah berupa string terkompresi
 *   yang langsung bisa diproses oleh _decompress().
 */

class LZString
{
    public static function decompressFromEncodedURIComponent($input)
    {
        if ($input === null) return "";
        if ($input === "") return null;

        // Langsung gunakan input apa adanya (tanpa base64/url decode)
        return self::_decompress(strlen($input), 32768, function ($index) use ($input) {
            return ord($input[$index]);
        });
    }

    private static function _decompress($length, $resetValue, $getNextValue)
    {
        $dictionary = [];
        $enlargeIn = 4;
        $dictSize = 4;
        $numBits = 3;
        $entry = "";
        $result = "";
        $w = "";
        $bits = 0;
        $maxpower = pow(2, 2);
        $power = 1;
        $c = "";

        $data = [
            'val' => $getNextValue(0),
            'position' => $resetValue,
            'index' => 1
        ];

        for ($i = 0; $i < 3; $i++) {
            $dictionary[$i] = chr($i);
        }

        $bits = 0;
        $maxpower = pow(2, 2);
        $power = 1;
        while ($power != $maxpower) {
            $resb = $data['val'] & $data['position'];
            $data['position'] >>= 1;
            if ($data['position'] == 0) {
                $data['position'] = $resetValue;
                $data['val'] = $getNextValue($data['index']++);
            }
            $bits |= ($resb > 0 ? 1 : 0) * $power;
            $power <<= 1;
        }

        switch ($bits) {
            case 0:
                $bits = 0;
                $maxpower = pow(2, 8);
                $power = 1;
                while ($power != $maxpower) {
                    $resb = $data['val'] & $data['position'];
                    $data['position'] >>= 1;
                    if ($data['position'] == 0) {
                        $data['position'] = $resetValue;
                        $data['val'] = $getNextValue($data['index']++);
                    }
                    $bits |= ($resb > 0 ? 1 : 0) * $power;
                    $power <<= 1;
                }
                $c = chr($bits);
                break;
            case 1:
                $bits = 0;
                $maxpower = pow(2, 16);
                $power = 1;
                while ($power != $maxpower) {
                    $resb = $data['val'] & $data['position'];
                    $data['position'] >>= 1;
                    if ($data['position'] == 0) {
                        $data['position'] = $resetValue;
                        $data['val'] = $getNextValue($data['index']++);
                    }
                    $bits |= ($resb > 0 ? 1 : 0) * $power;
                    $power <<= 1;
                }
                $c = chr($bits);
                break;
            case 2:
                return "";
        }

        $dictionary[3] = $c;
        $w = $c;
        $result = $c;

        while (true) {
            if ($data['index'] > $length) {
                return "";
            }

            $bits = 0;
            $maxpower = pow(2, $numBits);
            $power = 1;
            while ($power != $maxpower) {
                $resb = $data['val'] & $data['position'];
                $data['position'] >>= 1;
                if ($data['position'] == 0) {
                    $data['position'] = $resetValue;
                    $data['val'] = $getNextValue($data['index']++);
                }
                $bits |= ($resb > 0 ? 1 : 0) * $power;
                $power <<= 1;
            }

            $c = $bits;

            if ($c == 0) {
                $bits = 0;
                $maxpower = pow(2, 8);
                $power = 1;
                while ($power != $maxpower) {
                    $resb = $data['val'] & $data['position'];
                    $data['position'] >>= 1;
                    if ($data['position'] == 0) {
                        $data['position'] = $resetValue;
                        $data['val'] = $getNextValue($data['index']++);
                    }
                    $bits |= ($resb > 0 ? 1 : 0) * $power;
                    $power <<= 1;
                }
                $dictionary[$dictSize++] = chr($bits);
                $c = $dictSize - 1;
                $enlargeIn--;
            } elseif ($c == 1) {
                $bits = 0;
                $maxpower = pow(2, 16);
                $power = 1;
                while ($power != $maxpower) {
                    $resb = $data['val'] & $data['position'];
                    $data['position'] >>= 1;
                    if ($data['position'] == 0) {
                        $data['position'] = $resetValue;
                        $data['val'] = $getNextValue($data['index']++);
                    }
                    $bits |= ($resb > 0 ? 1 : 0) * $power;
                    $power <<= 1;
                }
                $dictionary[$dictSize++] = chr($bits);
                $c = $dictSize - 1;
                $enlargeIn--;
            } elseif ($c == 2) {
                return $result;
            }

            if ($enlargeIn == 0) {
                $enlargeIn = pow(2, $numBits);
                $numBits++;
            }

            if (isset($dictionary[$c])) {
                $entry = $dictionary[$c];
            } elseif ($c === $dictSize) {
                $entry = $w . $w[0];
            } else {
                return null;
            }

            $result .= $entry;
            $dictionary[$dictSize++] = $w . $entry[0];
            $enlargeIn--;
            $w = $entry;

            if ($enlargeIn == 0) {
                $enlargeIn = pow(2, $numBits);
                $numBits++;
            }
        }
    }
}
