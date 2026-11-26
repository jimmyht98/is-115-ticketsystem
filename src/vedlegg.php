<?php
namespace Saklig;

use finfo;

/** Leser bare ekte HTTP-opplastinger; klientens MIME-type og filsti stoles ikke på */
final class Vedlegg
{
    /** Validerer en opplastet fil og returnerer navn, MIME-type og innhold. Feil legges i $errors. */
    public static function read(mixed $file, array &$errors): ?array 
    {
        if ($file === null) {
            return null;
        }

        if (!is_array($file) || !is_int($file['error'] ?? null)) {
            $errors[] = 'Ugyldig vedlegg.';
            return null;
        }

        // Avslutt tidlig når vedlegg mangler eller opplastingen har feilet
        switch ($file['error']) {
            case UPLOAD_ERR_NO_FILE:
                return null;

            case UPLOAD_ERR_OK:
                break;

            default:
                $errors[] = 'Vedlegget kunne ikke lastes opp. Maksimal størrelse er 6 MB (og begrenses også av PHP-oppsettet).';
                return null;
        }

        if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Ugyldig opplasting.';
            return null;
        }
        
        // Filstørrelse og type sjekkes først, før filinnholdet leses
        $size = filesize($file['tmp_name']);
        if (!$size || $size > 6 * 1024 * 1024) {
            $errors[] = 'Vedlegget må være mellom 1 byte og 6 MB.';
            return null;
        }

        $allowedTypes = [
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
        ];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $originalName = self::filename(is_string($file['name'] ?? null) ? $file['name'] : '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!isset($allowedTypes[$mime]) || !in_array($extension, $allowedTypes[$mime], true)) {
            $errors[] = 'Vedlegget må være en PDF-, JPG- eller PNG-fil med samsvarende filinnhold.';
            return null;
        }

        // Vent med å lese filinnholdet til hele skjemaet er gyldig
        if ($errors) {
            return null;
        }

        $data = file_get_contents($file['tmp_name']);
        if ($data === false) {
            $errors[] = 'Kunne ikke lese vedlegget. Prøv igjen.';
            return null;
        }

        // Binærdata lagres i databasen, uten offentlig filsti
        return [
            'name' => $originalName,
            'mime' => $mime,
            'data' => $data,
        ];
    }

    /** Lager et trygt visningsnavn av filnavnet fra nettleseren. */
    public static function filename(string $name): string
    {
        // Filnavnet er kun metadata: fjern stier og usynlige kontrolltegn.
        $name = mb_convert_encoding($name, 'UTF-8', 'UTF-8');
        $name = basename(str_replace('\\', '/', $name));
        $name = trim(preg_replace('/[\p{Cc}\p{Cf}]/u', '', $name), " .");
        if ($name === '') return 'vedlegg';

        // Databasen har plass til 100 tegn. Behold filendelsen ved forkorting.
        if (mb_strlen($name, 'UTF-8') > 100) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $suffix = $extension !== '' && mb_strlen($extension, 'UTF-8') <= 10 ? '.' . $extension : '';
            $name = mb_substr($name, 0, 100 - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
        }
        return $name;
    }

    /** Bygger nedlastingsheaderen med originalt filnavn. */
    public static function contentDisposition(string $name): string
    {
        $name = self::filename($name);
        // ASCII-reserve for eldre nettlesere; filename* bevarer norske tegn og emoji.
        $fallback = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name);
        return 'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name);
    }

}
