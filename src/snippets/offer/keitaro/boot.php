<?php
  ini_set('display_errors', '0');
  require_once __DIR__ . '/../settings/vendor/autoload.php';

  $country = 'CA';
  $lang = 'en';

  $LP_REQUIRE_CLICK = false;

  if (!isset($rawClick) && !isset($click) && $LP_REQUIRE_CLICK) {
    return;
  }

  $rawClick = $rawClick ?? ($click ?? null);

  $lpDecode = static function ($v) {
    if (!is_string($v)) { return $v; }
    for ($i = 0; $i < 3 && preg_match('/%[0-9A-Fa-f]{2}/', $v); $i++) { $v = rawurldecode($v); }
    return $v;
  };
  $get_product = $lpDecode($_GET['product'] ?? null);
  $get_advertiser = $lpDecode($_GET['advertiser'] ?? null);
  try {
    $payloadSecret = (string) (new \Core\Config(__DIR__ . '/../settings/config.php'))->get('security', 'offer_payload_secret');
    $opened = \Core\OfferPayload::open($lpDecode((string) ($_GET['d'] ?? '')), $payloadSecret);
    if (is_array($opened)) {
      if ($opened['product'] !== '') {
        $get_product = $opened['product'];
      }
      if ($opened['advertiser'] !== '') {
        $get_advertiser = $opened['advertiser'];
      }
    }
  } catch (\Throwable $e) {
    error_log($e->getMessage());
  }

  try {
    $app = new \Core\App(
      __DIR__ . '/../settings/config.php',
      $rawClick
    );

    $data = $app->getData(null, $country . '-' . $lang);

    if (!$data) {
      $data = $app->getData($country);
    }

    $product_name = $data['product_name'] ?? '';
    $advertiser_name = $data['advertising_name'] ?? '';

    if (!empty($get_product)) {
      $product_name = $get_product;
    }

    if (!empty($get_advertiser)) {
      $advertiser_name = $get_advertiser;
    }
  } catch (\Throwable $e) {
    error_log($e->getMessage());
    $product_name = $product_name ?? ($get_product ?? '');
    $advertiser_name = $advertiser_name ?? ($get_advertiser ?? '');
  }

  try {
    $csrfSecret = (string) (new \Core\Config(__DIR__ . '/../settings/config.php'))->get('security', 'csrf_secret');
  } catch (\Throwable $e) {
    $csrfSecret = '';
    error_log('[lp] csrf secret: ' . $e->getMessage());
  }
?>
<?php
  $land = 'http://' . ($_SERVER['HTTP_HOST'] ?? '') . strtok($_SERVER['REQUEST_URI'] ?? '', '?');
?>
