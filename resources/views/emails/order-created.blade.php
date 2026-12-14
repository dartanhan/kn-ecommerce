<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Pedido {{ $order->code }} — KN Cosméticos</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F3EE; font-family:'Helvetica Neue', Helvetica, Arial, sans-serif; color:#1C1412;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F3EE; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px; background-color:#FFFFFF; border:1px solid #E6DED6; border-radius:12px; overflow:hidden;">
                    <tr>
                        <td align="center" style="background-color:#1C1412; padding:26px 32px; border-bottom:3px solid #B0894D;">
                            <div style="font-family:Georgia, 'Times New Roman', serif; font-size:24px; font-weight:600; color:#F7F3EE; letter-spacing:1px;">
                                KN Cosméticos
                            </div>
                            <div style="font-size:11px; text-transform:uppercase; letter-spacing:2px; color:#B0894D; margin-top:6px;">
                                Pedido {{ $order->code }}
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 12px 0; font-family:Georgia, 'Times New Roman', serif; font-size:24px; font-weight:600; color:#1C1412;">
                                Olá, {{ $order->customer_name }}!
                            </h1>
                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#6B5F5A;">
                                Recebemos o seu pedido <strong style="color:#7A1F3D;">{{ $order->code }}</strong>. Confira abaixo o resumo dos produtos:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-top:1px solid #E6DED6; border-bottom:1px solid #E6DED6; margin-bottom:20px;">
                                @foreach($order->items as $item)
                                    <tr>
                                        <td style="padding:10px 0; font-size:13px; color:#1C1412;">
                                            <strong>{{ $item->quantity }}x</strong> {{ $item->product_name }}
                                            @if($item->variant_name)
                                                <span style="color:#6B5F5A;">({{ $item->variant_name }})</span>
                                            @endif
                                        </td>
                                        <td align="right" style="padding:10px 0; font-size:13px; font-weight:600; color:#1C1412;">
                                            R$ {{ number_format((float) $item->subtotal, 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td style="padding:12px 0 4px 0; border-top:1px solid #E6DED6; font-size:14px; font-weight:700; color:#1C1412;">
                                        Total dos Produtos
                                    </td>
                                    <td align="right" style="padding:12px 0 4px 0; border-top:1px solid #E6DED6; font-size:14px; font-weight:700; color:#7A1F3D;">
                                        R$ {{ number_format((float) $order->total, 2, ',', '.') }}
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 18px 0; font-size:12px; line-height:1.6; color:#6B5F5A;">
                                <strong>Modalidade de entrega:</strong> {{ $order->delivery_type }} (taxa combinada/paga à parte, não inclusa no link de pagamento).
                            </p>

                            @if($order->status !== 'pago' && !empty($order->payment_url))
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:24px 0;">
                                    <tr>
                                        <td align="center">
                                            <a href="{{ $order->payment_url }}"
                                               style="display:inline-block; background-color:#2F6B4F; color:#FFFFFF; text-decoration:none; font-size:14px; font-weight:700; padding:14px 28px; border-radius:8px;">
                                                Pagar Agora ({{ $order->payment_provider === 'mercadopago' ? 'MercadoPago' : 'InfinitePay' }})
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <div style="text-align:center; margin-top:12px;">
                                <a href="{{ route('order.tracking', ['code' => $order->code]) }}" style="font-size:12px; color:#7A1F3D; font-weight:600; text-decoration:underline;">
                                    Acompanhar Status do Pedido
                                </a>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="background-color:#F7F3EE; padding:16px 32px; border-top:1px solid #E6DED6; font-size:11px; color:#6B5F5A;">
                            © {{ date('Y') }} KN Cosméticos • Todos os direitos reservados.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
