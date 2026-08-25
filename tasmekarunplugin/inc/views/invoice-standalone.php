<?php
defined( 'ABSPATH' ) || exit;
$raw  = (string) get_query_var( 'tk_inv' );
$data = json_decode( base64_decode( strtr( $raw, '-_', '+/' ) ), true );
if ( ! is_array( $data ) ) { status_header( 404 ); echo '<!doctype html><html dir="rtl"><body style="font-family:sans-serif;text-align:center;padding:60px">فاکتور نامعتبر است.</body></html>'; exit; }
$brand = isset( $data['custom'] ) ? $data['custom'] : array();
$on = ! empty( $brand['on'] );
$meta = isset( $data['meta'] ) ? $data['meta'] : array();
$store = $on ? ( ! empty( $brand['seller'] ) ? $brand['seller'] : 'فروشنده' ) : 'تسمه کارون';
$site = $on ? ( ! empty( $brand['site'] ) ? $brand['site'] : '' ) : ( isset( $meta['site'] ) ? $meta['site'] : 'tasmekarun.ir' );
$logo = $on ? ( ! empty( $brand['logo'] ) ? $brand['logo'] : '' ) : ( isset( $meta['logo'] ) ? $meta['logo'] : '' );
$phone = $on ? ( ! empty( $brand['phone'] ) ? $brand['phone'] : '' ) : ( isset( $meta['phone'] ) ? $meta['phone'] : '' );
$phone_show = $on ? ( $phone ? tk_pretty_phone( $phone ) : '' ) : ( function_exists( 'tk_phones_str' ) ? tk_phones_str( 'invoice' ) : tk_pretty_phone( $phone ) );
$tk_set2 = get_option( 'tk_settings', array() );
$store_addr = is_array( $tk_set2 ) && isset( $tk_set2['store_address'] ) ? trim( (string) $tk_set2['store_address'] ) : '';
$addr_show = $on ? ( isset( $brand['addr'] ) ? trim( (string) $brand['addr'] ) : '' ) : $store_addr;
$buyer      = isset( $brand['buyer'] ) ? (string) $brand['buyer'] : '';
$buyerphone = isset( $brand['buyerphone'] ) ? (string) $brand['buyerphone'] : '';
$buyeraddr  = isset( $brand['buyeraddr'] ) ? (string) $brand['buyeraddr'] : '';
$t     = isset( $data['totals'] ) ? (array) $data['totals'] : array( 'total' => 0, 'disc' => 0, 'payable' => 0, 'pct' => 0 );
$rows  = isset( $data['rows'] ) ? (array) $data['rows'] : array();
$disc_vals = array();
foreach ( $rows as $r ) { $disc_vals[] = (float) ( isset( $r['disc'] ) ? $r['disc'] : 0 ); }
$has_any_disc = false; foreach ( $disc_vals as $dv ) { if ( $dv > 0 ) { $has_any_disc = true; break; } }
$all_same_disc = ( count( array_unique( $disc_vals ) ) <= 1 );
$show_disc_col = $has_any_disc && ! $all_same_disc;
$uniform_rate = ( $has_any_disc && $all_same_disc ) ? max( $disc_vals ) : null;
/* ---------- اعداد فارسی، دقیقاً مثل نمونه ---------- */
function tk_fa_digits( $s ) {
	return str_replace( array( '0','1','2','3','4','5','6','7','8','9' ), array( '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ), (string) $s );
}
function tk_fa_num( $n ) {
	return tk_fa_digits( number_format( (float) $n ) );
}
$date_src = ! empty( $brand['date'] ) ? (string) $brand['date'] : ( function_exists( 'tk_jalali_str' ) ? tk_jalali_str() : '' );
$dp = explode( '/', $date_src );
$date = ( 3 === count( $dp ) ) ? $dp[0] . '/' . str_pad( $dp[1], 2, '0', STR_PAD_LEFT ) . '/' . str_pad( $dp[2], 2, '0', STR_PAD_LEFT ) : $date_src;
$date = tk_fa_digits( $date );
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>فاکتور خرید</title>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap" rel="stylesheet">
<style id="pagecss"></style>
<style>
*{box-sizing:border-box;margin:0;padding:0;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
body{font-family:'Vazirmatn',Tahoma,sans-serif;background:#e9e9e9;color:#1a1a1a}
.tk-bar{position:sticky;top:0;z-index:9;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 14px;background:#fff;border-bottom:1px solid #ddd;font-family:'Vazirmatn',Tahoma,sans-serif}
.tk-bar button{border:1px solid #ccc;background:#fff;border-radius:6px;padding:6px 12px;cursor:pointer;font-family:inherit;font-size:12px}
.tk-bar button.on{background:#edf0f8;border-color:#91a5c0}
.bar-left,.bar-right{display:flex;gap:6px}
.page{width:210mm;min-height:280mm;margin:12px auto;background:#fff;
padding:40px 38px 50px;box-shadow:0 1px 5px rgba(0,0,0,.3);position:relative}
@page{size:210mm 280mm;margin:0}
@media print{body{background:none}.page{margin:0;box-shadow:none}.tk-bar{display:none}}
.title{text-align:center;font-size:20px;font-weight:700;margin-bottom:26px}
.header{display:flex;justify-content:space-between;align-items:flex-start;margin-top:8px}
.logo{text-align:center;width:70px}
.logo svg{width:57px;height:57px;display:block;margin:0 auto 2px}
.logo img{width:57px;height:57px;object-fit:contain;display:block;margin:0 auto 2px;filter:url(#tk-logo-2tone)}
.logo-tint{width:57px;height:57px;object-fit:contain;display:block;margin:0 auto 2px;filter:url(#tk-logo-3tone)}
.logo .name{font-size:15px;font-weight:700;color:#91a5c0;white-space:nowrap}
.factor-info{margin-left:126px;font-size:13px;line-height:28px}
.parties{display:flex;justify-content:space-between;margin-top:62px;font-size:13px}
.parties .left{margin-left:220px}
.hamrah{margin-top:20px;font-size:13px}
.table-wrap{border:1px solid #cfd4df;border-radius:8px;overflow:hidden;margin-top:10px}
table{width:100%;border-collapse:collapse;font-size:13px}
thead th{background:#edf0f8;font-weight:700;text-align:center;padding:9px 5px;
border-left:1px solid #d8dce6}
thead th:last-child{border-left:none}
tbody td{padding:8px 6px;border-top:1px solid #d8dce6;border-left:1px solid #d8dce6;
text-align:center}
tbody td:last-child{border-left:none}
td.start{text-align:right}
.num{font-weight:700}
.unit{color:#9aa1ad;font-size:10px}
.totals{width:280px;margin-top:14px;margin-right:auto;margin-left:38px;font-size:13px}
.trow{display:flex;justify-content:space-between;align-items:center;padding:10px 0}
.trow.border{border-bottom:1px solid #ddd}
.tval{font-weight:700;font-size:15px}
.signature{margin-top:72px;font-size:14px}
/* فوتر چسبیده به انتهای مطلق صفحه */
.footer{position:absolute;bottom:0;left:0;right:0;background:#e8e8e8;min-height:42px;
display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:10px;padding:6px 18px}
.footer .design{display:flex;align-items:center;gap:9px;color:#8f8f8f;font-size:12px;justify-self:start}
.footer .addr{justify-self:center;text-align:center;font-size:11px;color:#8f8f8f}
.footer .url{color:#9b9b9b;font-size:12px;direction:ltr;justify-self:end}
</style>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
<filter id="tk-logo-2tone">
<feColorMatrix type="matrix" values="0.2126 0.7152 0.0722 0 0  0.2126 0.7152 0.0722 0 0  0.2126 0.7152 0.0722 0 0  0 0 0 1 0"/>
<feComponentTransfer>
<feFuncR type="discrete" tableValues="0.569 0.569 0.929"/>
<feFuncG type="discrete" tableValues="0.647 0.647 0.941"/>
<feFuncB type="discrete" tableValues="0.753 0.753 0.973"/>
</feComponentTransfer>
</filter>
</svg>
<div class="tk-bar">
<div class="bar-right"><button id="btn-a4" class="on">A4</button><button id="btn-a5">A5</button></div>
<div class="bar-left"><button id="btn-share">اشتراک</button><button id="btn-print">چاپ</button></div>
</div>
<div class="page">

  <h1 class="title">فاکتور خرید</h1>

  <div class="header">
    <div class="logo">
      <?php if ( $logo ) { echo '<img id="tk-inv-logo" src="' . esc_url( $logo ) . '" alt="">'; } elseif ( ! $on ) { ?>
      <svg viewBox="0 0 48 48">
        <circle cx="24" cy="28" r="11" fill="none" stroke="#91a5c0" stroke-width="5"/>
        <circle cx="24" cy="11" r="4" fill="#91a5c0"/>
        <path d="M6 28a18 18 0 0 0 36 0" fill="none" stroke="#c2cddd" stroke-width="3" stroke-dasharray="3 3"/>
      </svg>
      <?php } ?>
      <div class="name"><?php echo esc_html( $store ); ?></div>
    </div>
    <div class="factor-info">
      <div><b>شماره فاکتور:</b> <?php echo esc_html( $data['invNo'] ); ?>-</div>
      <div><b>تاریخ صدور:</b> <?php echo esc_html( $date ); ?></div>
    </div>
  </div>

  <div class="parties">
    <div><b>شخص/شرکت:</b> <?php echo esc_html( $buyer !== '' ? $buyer : '—' ); ?></div>
    <div class="left"><b>همراه:</b> <?php echo esc_html( $buyerphone ? tk_pretty_phone( $buyerphone ) : '' ); ?></div>
  </div>
  <div class="hamrah"><b>آدرس:</b> <?php echo esc_html( $buyeraddr ); ?></div>

  <div class="table-wrap">
<table>
<thead>
<tr>
<th style="width:4%">#</th>
<th style="width:<?php echo $show_disc_col ? '30' : '36'; ?>%">شرح</th>
<th style="width:10%">تعداد</th>
<th style="width:10%">ضریب</th>
<th style="width:<?php echo $show_disc_col ? '18' : '20'; ?>%">مبلغ واحد</th>
<?php if ( $show_disc_col ) : ?><th style="width:10%">تخفیف</th><?php endif; ?>
<th style="width:<?php echo $show_disc_col ? '18' : '20'; ?>%">مبلغ کل</th>
</tr>
</thead>
<tbody>
<?php $i = 0; foreach ( $rows as $r ) : $i++; ?>
<tr>
<td><?php echo tk_fa_digits( $i ); ?></td>
<td><?php
$desc = $r['sku'];
$bn = ( isset( $r['brand_en'] ) && $r['brand_en'] ) ? $r['brand_en'] : ( ( isset( $r['brand'] ) && $r['brand'] ) ? $r['brand'] : '' );
if ( $bn ) { $desc .= ' ' . $bn; }
echo esc_html( trim( $desc ) );
?></td>
<td class="start"><span class="num"><?php echo tk_fa_num( $r['qty'] ); ?></span></td>
<td class="start"><span class="num"><?php echo ( isset( $r['coef'] ) && null !== $r['coef'] ) ? tk_fa_num( $r['coef'] ) : '—'; ?></span></td>
<td class="start"><span class="num"><?php echo tk_fa_num( $r['unit'] ); ?></span> <span class="unit">ریال</span></td>
<?php if ( $show_disc_col ) : ?><td><?php echo $r['disc'] > 0 ? tk_fa_num( $r['disc'] ) . '٪' : '۰'; ?></td><?php endif; ?>
<td class="start"><span class="num"><?php echo tk_fa_num( (float) $r['unit'] * (float) $r['qty'] ); ?></span> <span class="unit">ریال</span></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

  <div class="totals">
    <div class="trow border">
      <b>مبلغ کل</b>
      <span class="tval"><?php echo tk_fa_num( $t['total'] ); ?> <span class="unit">ریال</span></span>
    </div>
    <?php if ( $t['disc'] > 0 ) : ?>
    <div class="trow border">
      <b>تخفیف<?php echo $uniform_rate ? ' (' . tk_fa_num( $uniform_rate ) . '٪)' : ''; ?></b>
      <span class="tval">−<?php echo tk_fa_num( $t['disc'] ); ?> <span class="unit">ریال</span></span>
    </div>
    <?php endif; ?>
    <div class="trow">
      <b>مجموع</b>
      <span class="tval"><?php echo tk_fa_num( $t['payable'] ); ?> <span class="unit">ریال</span></span>
    </div>
  </div>

  <div class="signature">محل امضا خریدار</div>

  <div class="footer">
<div class="design"><span><?php echo esc_html( $phone_show ? 'تماس: ' . $phone_show : '' ); ?></span></div>
<div class="addr"><?php echo esc_html( $addr_show ? 'آدرس: ' . $addr_show : '' ); ?></div>
<div class="url"><?php echo esc_html( $site ); ?></div>
</div>

</div>
<script>
(function(){
var css=document.getElementById('pagecss');
function setSize(s){
if(s==='a4'){ css.textContent=''; }
else{ css.textContent='@page{size:148mm 210mm;margin:0}.page{width:148mm;min-height:210mm;padding:24px 20px 44px}'; }
document.getElementById('btn-a4').classList.toggle('on',s==='a4');
document.getElementById('btn-a5').classList.toggle('on',s==='a5');
}
document.getElementById('btn-a4').addEventListener('click',function(){setSize('a4');});
document.getElementById('btn-a5').addEventListener('click',function(){setSize('a5');});
document.getElementById('btn-print').addEventListener('click',function(){window.print();});
function copyText(u){
function done(){ alert('لینک فاکتور کپی شد ✔'); }
function fallback(){
var ta=document.createElement('textarea'); ta.value=u; ta.style.position='fixed'; ta.opacity='0';
document.body.appendChild(ta); ta.select();
try{ document.execCommand('copy'); done(); }catch(e){ prompt('لینک را کپی کنید:', u); }
document.body.removeChild(ta);
}
if ( navigator.clipboard && window.isSecureContext ) navigator.clipboard.writeText(u).then(done, fallback);
else fallback();
}
document.getElementById('btn-share').addEventListener('click',function(){
var u=location.href;
copyText(u);
if ( navigator.share ) navigator.share({title:document.title,url:u}).catch(function(){});
});
})();
</script>
<script>
(function(){
var img=document.getElementById('tk-inv-logo');
if(!img){return;}
var C1=[145,165,192],C2=[237,240,248],done=false;
function lum(r,g,b){return 0.2126*r+0.7152*g+0.0722*b;}
function run(){
if(done){return;}
try{
var w=img.naturalWidth,h=img.naturalHeight;
if(!w||!h){return;}
var c=document.createElement('canvas');c.width=w;c.height=h;
var x=c.getContext('2d',{willReadFrequently:true});
x.drawImage(img,0,0);
var d=x.getImageData(0,0,w,h),p=d.data,i,a,key,seen={},distinct=0,dark=0,light=0;
for(i=0;i<p.length;i+=4){a=p[i+3];if(a<10){continue;}
key=(p[i]>>5)+','+(p[i+1]>>5)+','+(p[i+2]>>5);
if(!seen[key]){seen[key]=1;distinct++;}
if(lum(p[i],p[i+1],p[i+2])<128){dark++;}else{light++;}
}
var mono=(distinct<=2);
var darkGetsC1=(dark>=light);
for(i=0;i<p.length;i+=4){a=p[i+3];if(a<10){continue;}
var col;
if(mono){col=C1;}
else{col=((lum(p[i],p[i+1],p[i+2])<128)===darkGetsC1)?C1:C2;}
p[i]=col[0];p[i+1]=col[1];p[i+2]=col[2];
}
x.putImageData(d,0,0);
done=true;
img.src=c.toDataURL('image/png');
}catch(e){}
}
if(img.complete&&img.naturalWidth){run();}else{img.addEventListener('load',run);}
})();
</script>
</body></html>