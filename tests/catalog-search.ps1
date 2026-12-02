$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8895/?post_type=product'
function Test-Results($label, $params, [string[]]$expected) {
    $url = $base
    foreach ($key in $params.Keys) { $url += '&' + $key + '=' + [uri]::EscapeDataString($params[$key]) }
    $response = Invoke-WebRequest -UseBasicParsing $url
    $cards = [regex]::Matches($response.Content, '<h2[^>]*class="woocommerce-loop-product__title"[^>]*>([^<]*)</h2>')
    $names = @($cards | ForEach-Object { [Net.WebUtility]::HtmlDecode($_.Groups[1].Value) })
    if ($response.StatusCode -ne 200 -or $names.Count -ne $expected.Count) { throw "$label returned $($names.Count) unexpected cards" }
    foreach ($name in $expected) { if (!$names.Contains($name)) { throw "$label missing $name" } }
    if (!$names.Count -and !$response.Content.Contains('browse all products')) { throw "$label lacks recovery link" }
    Write-Output "PASS $label ($($names.Count))"
}
$max='Apple AirPods Max · Silver'
$mini='HomePod mini · Cosmic Grey'
$case='iPhone 12 Silicone Case · Plum'
Test-Results 'SKU case-insensitive' @{s='stockify-demo-103'} @($mini)
Test-Results 'SKU with Bangla digits' @{s='STOCKIFY-DEMO-১০১'} @($max)
Test-Results 'English model' @{s='HomePod mini'} @($mini)
Test-Results 'Bangla model' @{s='হোমপড মিনি'} @($mini)
Test-Results 'Bangla numeral and spacing' @{s='আইফোন   ১২'} @($case)
Test-Results 'Bangla brand' @{s='অ্যাপল'} @($max,$mini,$case)
Test-Results 'English brand' @{s='Apple'} @($max,$mini,$case)
Test-Results 'English brand and category' @{s='Apple';department='audio'} @($max,$mini)
Test-Results 'Bangla brand and category' @{s='অ্যাপল';department='audio'} @($max,$mini)
Test-Results 'Combined maker, stock and budget' @{s='';maker='apple';department='audio';availability='instock';price_to='১৩০০০'} @($mini)
Test-Results 'Inclusive price limit' @{price_from='2490';price_to='2490'} @($case)
Test-Results 'No matching stock' @{availability='outofstock'} @()
Test-Results 'Invalid price range' @{price_from='100';price_to='1'} @()
Test-Results 'Unknown term' @{maker='fixture-missing'} @()
Test-Results 'Literal percent' @{s='nothing%found'} @()
Test-Results 'No result' @{s='unlisted-xyz'} @()
Test-Results 'Exact metadata-only model identifier' @{s='SBD-MINI-02'} @($mini)
Test-Results 'Mixed-script model identifier' @{s='SBD-CASE-১২'} @($case)
