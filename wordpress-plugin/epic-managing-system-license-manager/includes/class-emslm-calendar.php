<?php
/**
 * Persian Jalali & Dual-Date Calendar Utility for EMSLM.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Calendar {

    /**
     * Converts Gregorian date (Y, m, d) to Persian Jalali array [jy, jm, jd].
     */
    public static function gregorian_to_jalali( $gy, $gm, $gd ) {
        $g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
        $gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
        $days  = 355666 + ( 365 * $gy ) + ( (int) ( ( $gy2 + 3 ) / 4 ) ) - ( (int) ( ( $gy2 + 99 ) / 100 ) ) + ( (int) ( ( $gy2 + 399 ) / 400 ) ) + $gd + $g_d_m[ $gm - 1 ];
        $jy    = -1595 + ( 33 * ( (int) ( $days / 12053 ) ) );
        $days %= 12053;
        $jy   += 4 * ( (int) ( $days / 1461 ) );
        $days %= 1461;
        if ( $days > 365 ) {
            $jy   += (int) ( ( $days - 1 ) / 365 );
            $days  = ( $days - 1 ) % 365;
        }
        if ( $days < 186 ) {
            $jm = 1 + (int) ( $days / 31 );
            $jd = 1 + ( $days % 31 );
        } else {
            $jm = 7 + (int) ( ( $days - 186 ) / 30 );
            $jd = 1 + ( ( $days - 186 ) % 30 );
        }
        return array( $jy, $jm, $jd );
    }

    /**
     * Converts English digits to Persian digits for readable UI output.
     */
    public static function fa_digits( $str ) {
        $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        $fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        return str_replace( $en, $fa, (string) $str );
    }

    /**
     * Formats a MySQL datetime or Unix timestamp as "1405/09/19 14:30 (2026-12-10)".
     */
    public static function format_dual( $datetime_or_ts, $with_time = true ) {
        if ( empty( $datetime_or_ts ) || $datetime_or_ts === '0000-00-00 00:00:00' ) {
            return '—';
        }
        $ts = is_numeric( $datetime_or_ts ) ? (int) $datetime_or_ts : strtotime( (string) $datetime_or_ts );
        if ( ! $ts || $ts <= 0 ) {
            return (string) $datetime_or_ts;
        }
        $gy = (int) gmdate( 'Y', $ts );
        $gm = (int) gmdate( 'n', $ts );
        $gd = (int) gmdate( 'j', $ts );
        list( $jy, $jm, $jd ) = self::gregorian_to_jalali( $gy, $gm, $gd );

        $jalali = sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );
        $greg   = gmdate( 'Y-m-d', $ts );
        if ( $with_time ) {
            $time = gmdate( 'H:i', $ts );
            return self::fa_digits( $jalali . ' ' . $time ) . ' (' . $greg . ')';
        }
        return self::fa_digits( $jalali ) . ' (' . $greg . ')';
    }

    public static function format_jalali_only( $datetime_or_ts ) {
        if ( empty( $datetime_or_ts ) ) {
            return '—';
        }
        $ts = is_numeric( $datetime_or_ts ) ? (int) $datetime_or_ts : strtotime( (string) $datetime_or_ts );
        if ( ! $ts || $ts <= 0 ) {
            return '—';
        }
        list( $jy, $jm, $jd ) = self::gregorian_to_jalali(
            (int) gmdate( 'Y', $ts ),
            (int) gmdate( 'n', $ts ),
            (int) gmdate( 'j', $ts )
        );
        return sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );
    }
}
