<p>Llegó una consulta desde la tienda online.</p>
<p>
    <strong>Nombre:</strong> {{ $name }}<br>
    <strong>Email:</strong> {{ $email }}<br>
    @if($phone)
        <strong>Teléfono:</strong> {{ $phone }}<br>
    @endif
    <strong>Asunto:</strong> {{ $topic }}
</p>
<p>{!! nl2br(e($inquiry)) !!}</p>
