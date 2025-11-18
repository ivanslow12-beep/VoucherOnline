<?php /* Internet – Pricing Cards (Bootstrap) */ ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Paket Internet Rumah</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- pakai asset seperti contohmu -->
  <link rel="stylesheet" href="b3/css/bootstrap.min.css">
  <script src="b3/js/jquery.min.js"></script>
  <script src="b3/js/bootstrap.min.js"></script>
  <style>
    body{background:#f7fafc}
    .halamanvoucher{max-width:1100px;margin:30px auto}
    .paket-title{text-align:center;font-weight:800;letter-spacing:.3px}
    .panel{border-radius:10px;overflow:hidden;border-width:1px}
    .panel .panel-heading{color:#111;text-align:center;padding:14px 16px}
    .panel .panel-body{padding:22px 16px;text-align:center;background:#fafafa}
    .panel .panel-footer{text-align:center;font-weight:800}
    .border-panel1{border-color:#86efac}.bg-panel1{background:#86efac}
    .border-panel2{border-color:#fde68a}.bg-panel2{background:#fde68a}
    .border-panel3{border-color:#fca5a5}.bg-panel3{background:#fca5a5}
    .harga{font-size:34px;font-weight:900}
    .btn-buy{display:block;margin:12px auto 6px;padding:10px 14px;font-weight:800}
    .muted{color:#64748b}
    .qrbox{min-height:220px;border:1px dashed #e5e7eb;border-radius:10px;display:flex;align-items:center;justify-content:center}
    .qrbox img{max-width:240px;border-radius:8px}
  </style>
</head>
<body>
<div class="container halamanvoucher">
  <h3 class="paket-title">PAKET VOUCHER HOSTPOT</h3>
  <h5 class="text-center muted" style="margin-top:-8px">TENTUKAN PAKET VOUCHER SESUAI KEBUTUHAN</h5>
  <hr>
  <div id="cards" class="row paket"><!-- diisi via JS --></div>
  <hr>
</div>

<!-- Modal Pembayaran -->
<div id="payModal" class="modal fade" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><button class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Pilih Pembayaran</h4>
      </div>
      <div class="modal-body">
        <form class="form-horizontal" onsubmit="return false">
          <div class="form-group">
            <label class="col-sm-4 control-label">Nama Lengkap</label>
            <div class="col-sm-8"><input id="fullname" class="form-control" placeholder="Nama kamu"></div>
          </div>
          <div class="form-group">
            <label class="col-sm-4 control-label">No. WhatsApp</label>
            <div class="col-sm-8"><input id="phone" class="form-control" placeholder="628xx"></div>
          </div>
        </form>
        <div class="radio">
          <label><input type="radio" name="pay" checked> QRIS (TriPay)</label>
        </div>
        <div class="qrbox" id="qrisBox"><small>QR akan muncul setelah klik <b>Buat Tagihan</b></small></div>
        <p id="statusText" class="text-center muted" style="margin-top:8px"></p>
        <p class="text-center"><a id="payUrl" class="btn btn-link" target="_blank">Buka halaman pembayaran</a></p>
      </div>
      <div class="modal-footer">
        <a id="waLink" target="_blank" class="btn btn-success pull-left">Kirim ke WhatsApp</a>
        <button id="btnCreateBill" class="btn btn-primary">Buat Tagihan</button>
        <button class="btn btn-default" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script src="b3/js/jquery.min.js"></script>
<script src="b3/js/bootstrap.min.js"></script>
<script>
var selectedProfile=null, currentRef=null, poller=null;
function IDR(n){ return 'Rp '+Number(n||0).toLocaleString('id-ID'); }

function cardTemplate(p, idx){
  var colors=[['border-panel1','bg-panel1'],['border-panel2','bg-panel2'],['border-panel3','bg-panel3']];
  var c=colors[idx%colors.length];
  var rate=(p.rate||'').split('/')[0]||'—';
  var dur =(p.timeout||'').toLowerCase();
  var duration = dur.indexOf('d')>-1 ? (dur.split('d')[0]+' Hari') :
                 dur.indexOf('h')>-1 ? (dur.split('h')[0]+' Jam')  : 'Unlimited';
  return '\
  <div class="col-sm-4 col-xs-12">\
    <div class="panel '+c[0]+' text-center">\
      <div class="panel-heading '+c[1]+'"><h2>'+p.label+'</h2></div>\
      <div class="panel-body"><span class="harga">'+(rate.replace("M",""))+'</span> Mbps<br></div>\
      <div class="panel-footer">\
        '+IDR(p.price)+' <span class="muted">/ '+duration+'</span>\
        <button class="btn btn-primary btn-buy" data-name="'+p.name+'">Pilih Paket</button>\
      </div>\
    </div>\
  </div>';
}

function openPaySheet(p){
  selectedProfile=p; currentRef=null; if(poller) clearInterval(poller);
  $('#fullname').val(''); $('#phone').val('');
  $('#qrisBox').html('<small>QR akan muncul setelah klik <b>Buat Tagihan</b></small>');
  $('#statusText').text(''); $('#payUrl').removeAttr('href'); $('#waLink').attr('href','#');
  $('#payModal').modal('show');
}

function loadProfiles(){
  $.getJSON('api/list_profiles.php', function(j){
    if(!j.ok){ $('#cards').html('<div class="col-xs-12 text-center">Gagal memuat paket.</div>'); return; }
    var html='', list=j.profiles||[];
    list.forEach(function(p,i){ html+=cardTemplate(p,i); });
    $('#cards').html(html);
    // binding tombol
    $('.btn-buy').on('click', function(){
      var name=$(this).data('name');
      var p=list.find(function(x){return x.name===name;});
      openPaySheet(p);
    });
  });
}

$('#btnCreateBill').on('click', function(){
  var fullname=$('#fullname').val().trim(), phone=$('#phone').val().trim();
  if(!fullname||!phone){ alert('Isi nama & WhatsApp dulu ya.'); return; }
  if(!selectedProfile){ alert('Paket belum dipilih.'); return; }

  var $btn=$(this).prop('disabled',true);
  $.ajax({
    url:'api/create_tripay.php', method:'POST', contentType:'application/json',
    data: JSON.stringify({ fullname: fullname, phone: phone, profile: selectedProfile.name })
  }).done(function(data){
    if(!data.ok){ alert(data.error||'Gagal membuat transaksi'); return; }
    currentRef=data.reference;
    if(data.qr_image && data.qr_image.indexOf('data:image')===0){
      $('#qrisBox').html('<img src="'+data.qr_image+'">');
    }else if(data.qr_url){
      $('#qrisBox').html('<img src="'+data.qr_url+'">');
    }
    if(data.pay_url) $('#payUrl').attr('href',data.pay_url);

    if(poller) clearInterval(poller);
    poller=setInterval(checkPaid,3000);
    $('#statusText').text('Menunggu pembayaran…');
  }).fail(function(){ alert('Request gagal.'); })
    .always(function(){ $btn.prop('disabled',false); });
});

function checkPaid(){
  if(!currentRef) return;
  $.getJSON('api/check_status.php?reference='+encodeURIComponent(currentRef), function(j){
    var status=(j.status||'').toUpperCase();
    $('#statusText').text('Status: '+status);
    if(status==='PAID'){
      clearInterval(poller);
      $.getJSON('api/autologin.php?reference='+encodeURIComponent(currentRef), function(jj){
        var text=encodeURIComponent('Pembayaran BERHASIL%0ARef: '+currentRef+
          '%0APaket: '+selectedProfile.label+' ('+IDR(selectedProfile.price)+')%0ALink login: '+(jj.login_url||'')); 
        $('#waLink').attr('href','https://wa.me/'+$('#phone').val().trim()+'?text='+text);
        if(jj.login_url) location.href = jj.login_url;
      });
    }
  });
}

$(function(){ loadProfiles(); });
</script>
</body>
</html>
