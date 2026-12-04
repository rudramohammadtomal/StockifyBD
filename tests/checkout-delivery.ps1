$ErrorActionPreference='Stop'
$site='http://127.0.0.1:8896'
$lab=Join-Path $PSScriptRoot '../.local/wc-lab'
$cli=(Resolve-Path "$lab/../wp-cli.phar").Path
function Lab($code) {
    $result=& "$lab/php/php.exe" $cli "--path=$lab/wordpress" eval $code
    if ($LASTEXITCODE) {throw 'Lab fixture operation failed'}
    return $result
}
$guard=Lab 'echo wp_get_environment_type()."|".home_url()."|".trim(file_get_contents(dirname(FQDBDIR)."/fixture-marker"));'
if ($guard -ne "local|$site|stockifybd-wc002-offline-v1"){throw 'Expected marked lab'}
if(Get-NetTCPConnection -LocalPort 8896 -State Listen -ErrorAction SilentlyContinue){throw 'Port 8896 is occupied'}
$id=Lab '$p=new WC_Product_Simple();$p->set_name("WC006 synthetic accessory");$p->set_regular_price("1000");$p->set_status("publish");echo $p->save();'
if($id -notmatch '^\d+$'){throw 'Fixture product failed'}
$server=Start-Process -WindowStyle Hidden -FilePath "$lab/php/php.exe" -ArgumentList '-d','log_errors=1','-d',"error_log=$lab/wc006-errors.log",'-S','127.0.0.1:8896','-t',"$lab/wordpress" -PassThru
try {
    foreach($case in @(@('BD-13','English Fixture','Test Area','Test road','01700000000',70),@('BD-60','নমুনা গ্রাহক','পরীক্ষা এলাকা','নমুনা সড়ক','০১৭০০০০০০০০',130))){
        $session=[Microsoft.PowerShell.Commands.WebRequestSession]::new()
        $null=Invoke-WebRequest "$site/?add-to-cart=$id" -WebSession $session
        $checkoutUrl=Lab 'echo wc_get_checkout_url();'
        $page=Invoke-WebRequest $checkoutUrl -WebSession $session
        $nonce=[regex]::Match($page.Content,'name="woocommerce-process-checkout-nonce" value="([^"]+)"').Groups[1].Value
        if(!$nonce){throw 'Checkout nonce missing'}
        $zone=Lab ('echo array_values(WC_Shipping_Zones::get_zone_matching_package(["destination"=>["country"=>"BD","state"=>"'+$case[0]+'","postcode"=>""]])->get_shipping_methods(true))[0]->get_rate_id();')
        $attempt=[regex]::Match($page.Content,'name="stockifybd_cod_attempt" value="([^"]+)"').Groups[1].Value
        $body=@{stockifybd_cod_attempt=$attempt;billing_first_name=$case[1];billing_country='BD';billing_state=$case[0];billing_city=$case[2];billing_address_1=$case[3];billing_phone=$case[4];billing_email='';payment_method='cod';'shipping_method[0]'=$zone;'woocommerce-process-checkout-nonce'=$nonce;order_total='1'}
        # Run Woo's normal session refresh before submitting the selected method.
        $reviewNonce=[regex]::Match($page.Content,'"update_order_review_nonce":"([^"]+)"').Groups[1].Value
        if(!$reviewNonce){throw 'Review nonce missing'}
        $refresh=@{security=$reviewNonce;country='BD';state=$case[0];city=$case[2];address=$case[3];s_country='BD';s_state=$case[0];s_city=$case[2];s_address=$case[3];has_full_address='true';payment_method='cod'}
        $null=Invoke-RestMethod "$site/?wc-ajax=update_order_review" -Method Post -Body $refresh -WebSession $session
        $result=Invoke-RestMethod "$site/?wc-ajax=checkout" -Method Post -Body $body -WebSession $session
        if($result.result -ne 'success'){throw ('Guest checkout failed: '+[regex]::Replace([string]$result.messages,'<[^>]+>',' '))}
        $uri=[uri]$result.redirect
        $number=[regex]::Match($uri.PathAndQuery,'order-received(?:/|=)(\d+)').Groups[1].Value
        if(!$number){throw 'Missing confirmation'}
        $verify=Lab (' $o=wc_get_order('+ $number +'); echo wp_json_encode([$o->get_customer_id(),$o->get_payment_method(),(float)$o->get_shipping_total(),(float)$o->get_total(),$o->get_billing_state(),$o->get_billing_phone()==="+8801700000000",$o->get_billing_email(),$o->get_billing_city(),$o->get_billing_address_1()]);')
        $v=$verify | ConvertFrom-Json
        if($v[0] -ne 0 -or $v[1] -ne 'cod' -or $v[2] -ne $case[5] -or $v[3] -ne (1000+$case[5]) -or $v[4] -ne $case[0] -or !$v[5] -or $v[6] -or $v[7] -cne $case[2] -or $v[8] -cne $case[3]){throw 'Persisted order mismatch'}
        Write-Output "PASS guest COD $($case[0]): delivery $($v[2]), total $($v[3]), address and normalized mobile persisted"
    }
} finally {
    if(!$server.HasExited){$server.Kill();$server.WaitForExit()}
}
