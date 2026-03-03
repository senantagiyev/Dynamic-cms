@if ($qr)
    <div style="text-align: center;">
        <p><strong>Bu QR kodu Google Authenticator ilə skan edin:</strong></p>
        <img src="{{ $qr }}" alt="QR Code" style="margin: 15px auto; display:block;">
        <p style="margin-top:10px; font-size:14px; color:#555;">
            Bundan sonra login zamanı Google Authenticator tətbiqində göstərilən 6 rəqəmli kodu daxil edin.
        </p>
    </div>
@else
    <p style="color:red;">Bu istifadəçi üçün hələ secret generasiya olunmayıb.</p>
@endif
