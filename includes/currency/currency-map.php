<?php
/**
 * Wolve Loyalty – master currency map
 * Each entry: currency code  => [ 'symbol' => … , 'position' => 'prefix' | 'suffix' ]
 * "suffix" = the symbol / text comes **after** the amount (e.g. "3 kr")
 * "prefix" = the symbol / text comes **before** the amount (e.g. "$ 3")
 */

return [
  // Scandinavia
  'NOK' => ['symbol' => 'kr',   'position' => 'suffix'],
  'SEK' => ['symbol' => 'kr',   'position' => 'suffix'],
  'DKK' => ['symbol' => 'kr',   'position' => 'suffix'],
  'ISK' => ['symbol' => 'kr',   'position' => 'suffix'],

  // Major Global Currencies
  'EUR' => ['symbol' => '€',    'position' => 'prefix'],
  'USD' => ['symbol' => '$',    'position' => 'prefix'],
  'GBP' => ['symbol' => '£',    'position' => 'prefix'],
  'JPY' => ['symbol' => '¥',    'position' => 'prefix'],
  'CNY' => ['symbol' => '¥',    'position' => 'prefix'],
  'CHF' => ['symbol' => 'CHF',  'position' => 'prefix'],
  'CAD' => ['symbol' => 'CA$',  'position' => 'prefix'],
  'AUD' => ['symbol' => 'A$',   'position' => 'prefix'],

  // European Currencies
  'PLN' => ['symbol' => 'zł',  'position' => 'suffix'],
  'CZK' => ['symbol' => 'Kč',  'position' => 'suffix'],
  'HUF' => ['symbol' => 'Ft',  'position' => 'suffix'],
  'RON' => ['symbol' => 'lei', 'position' => 'suffix'],
  'BGN' => ['symbol' => 'лв',  'position' => 'suffix'],
  'HRK' => ['symbol' => 'kn',  'position' => 'suffix'],

  // Asian Currencies
  'INR' => ['symbol' => '₹',  'position' => 'prefix'],
  'SGD' => ['symbol' => 'S$', 'position' => 'prefix'],
  'HKD' => ['symbol' => 'HK$', 'position' => 'prefix'],
  'KRW' => ['symbol' => '₩',  'position' => 'prefix'],
  'TWD' => ['symbol' => 'NT$', 'position' => 'prefix'],
  'MYR' => ['symbol' => 'RM', 'position' => 'prefix'],
  'THB' => ['symbol' => '฿',  'position' => 'prefix'],
  'IDR' => ['symbol' => 'Rp', 'position' => 'prefix'],
  'PHP' => ['symbol' => '₱',  'position' => 'prefix'],

  // Middle Eastern Currencies
  'AED' => ['symbol' => 'AED', 'position' => 'prefix'],
  'SAR' => ['symbol' => 'SAR', 'position' => 'prefix'],
  'QAR' => ['symbol' => 'QAR', 'position' => 'prefix'],
  'KWD' => ['symbol' => 'KWD', 'position' => 'prefix'],
  'BHD' => ['symbol' => 'BHD', 'position' => 'prefix'],
  'OMR' => ['symbol' => 'OMR', 'position' => 'prefix'],

  // Other Major
  'BRL' => ['symbol' => 'R$',  'position' => 'prefix'],
  'MXN' => ['symbol' => 'MX$', 'position' => 'prefix'],
  'ZAR' => ['symbol' => 'R',   'position' => 'prefix'],
  'RUB' => ['symbol' => '₽',   'position' => 'prefix'],
  'TRY' => ['symbol' => '₺',   'position' => 'prefix'],
  'NZD' => ['symbol' => 'NZ$', 'position' => 'prefix'],

  // African Currencies
  'ZMW' => ['symbol' => 'ZK',  'position' => 'prefix'],
  'UGX' => ['symbol' => 'USh', 'position' => 'prefix'],
  'TZS' => ['symbol' => 'TSh', 'position' => 'prefix'],
  'KES' => ['symbol' => 'KSh', 'position' => 'prefix'],
  'NGN' => ['symbol' => '₦',   'position' => 'prefix'],
  'GHS' => ['symbol' => '₵',   'position' => 'prefix'],
  'MAD' => ['symbol' => 'MAD', 'position' => 'prefix'],
  'DZD' => ['symbol' => 'DZD', 'position' => 'prefix'],
  'TND' => ['symbol' => 'TND', 'position' => 'prefix'],
  'EGP' => ['symbol' => 'E£',  'position' => 'prefix'],
  'ETB' => ['symbol' => 'Br',  'position' => 'prefix'],

  // South American
  'ARS' => ['symbol' => 'AR$', 'position' => 'prefix'],
  'COP' => ['symbol' => 'COL$', 'position' => 'prefix'],
  'CLP' => ['symbol' => 'CLP$', 'position' => 'prefix'],
  'PEN' => ['symbol' => 'S/.',  'position' => 'prefix'],
  'UYU' => ['symbol' => 'UY$',  'position' => 'prefix'],
  'BOB' => ['symbol' => 'Bs',   'position' => 'prefix'],

  // Central America & Caribbean
  'CRC' => ['symbol' => '₡',    'position' => 'prefix'],
  'DOP' => ['symbol' => 'RD$',  'position' => 'prefix'],
  'GTQ' => ['symbol' => 'Q',    'position' => 'prefix'],
  'HNL' => ['symbol' => 'L',    'position' => 'prefix'],
  'NIO' => ['symbol' => 'C$',   'position' => 'prefix'],
  'BZD' => ['symbol' => 'BZ$',  'position' => 'prefix'],

  // Asian Additional
  'PKR' => ['symbol' => 'Rs',  'position' => 'prefix'],
  'BDT' => ['symbol' => '৳',   'position' => 'prefix'],
  'LKR' => ['symbol' => 'Rs',  'position' => 'prefix'],
  'NPR' => ['symbol' => 'Rs',  'position' => 'prefix'],
  'VND' => ['symbol' => '₫',   'position' => 'suffix'],
  'KHR' => ['symbol' => '៛',   'position' => 'prefix'],
  'MMK' => ['symbol' => 'K',    'position' => 'prefix'],
  'LAK' => ['symbol' => '₭',    'position' => 'prefix'],

  // Middle East Additional
  'JOD' => ['symbol' => 'JD',   'position' => 'prefix'],
  'LBP' => ['symbol' => 'LBP',  'position' => 'prefix'],
  'IRR' => ['symbol' => 'IRR',  'position' => 'prefix'],
  'IQD' => ['symbol' => 'IQD',  'position' => 'prefix'],

  // Europe Additional
  'GEL' => ['symbol' => '₾',    'position' => 'prefix'],
  'AMD' => ['symbol' => '֏',    'position' => 'prefix'],
  'AZN' => ['symbol' => '₼',    'position' => 'prefix'],
  'RSD' => ['symbol' => 'дин',  'position' => 'suffix'],
  'UAH' => ['symbol' => '₴',    'position' => 'prefix'],
  'ALL' => ['symbol' => 'L',    'position' => 'prefix'],
  'MKD' => ['symbol' => 'ден',  'position' => 'suffix'],
  'MDL' => ['symbol' => 'L',    'position' => 'prefix'],
  'KZT' => ['symbol' => '₸',    'position' => 'prefix'],
  'BYN' => ['symbol' => 'Br',   'position' => 'prefix'],

  // Oceania & Pacific
  'PGK' => ['symbol' => 'K',   'position' => 'prefix'],
  'FJD' => ['symbol' => 'FJ$', 'position' => 'prefix'],
  'WST' => ['symbol' => 'WS$', 'position' => 'prefix'],
  'TOP' => ['symbol' => 'T$',  'position' => 'prefix'],
  'VUV' => ['symbol' => 'Vt',  'position' => 'suffix'],

];
