<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirme seu e-mail — KN Cosméticos</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F3EE; font-family:'Helvetica Neue', Helvetica, Arial, sans-serif; color:#1C1412;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F3EE; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px; background-color:#FFFFFF; border:1px solid #E6DED6; border-radius:12px; overflow:hidden;">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="background-color:#1C1412; padding:28px 32px; border-bottom:3px solid #B0894D;">
                            <div style="font-family:Georgia, 'Times New Roman', serif; font-size:24px; font-weight:600; color:#F7F3EE; letter-spacing:1px;">
                                KN Cosméticos
                            </div>
                            <div style="font-size:11px; text-transform:uppercase; letter-spacing:2px; color:#B0894D; margin-top:6px;">
                                Esmaltaria &amp; Beleza Profissional
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:36px 32px 28px 32px;">
                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:#B0894D; margin-bottom:8px;">
                                Confirmação de Cadastro
                            </div>
                            <h1 style="margin:0 0 16px 0; font-family:Georgia, 'Times New Roman', serif; font-size:26px; font-weight:600; color:#1C1412; line-height:1.25;">
                                Olá, {{ $user->name }}!
                            </h1>
                            <p style="margin:0 0 18px 0; font-size:14px; line-height:1.65; color:#6B5F5A;">
                                Seja bem-vinda à <strong style="color:#1C1412;">KN Cosméticos</strong>. Para ativar sua conta, acompanhar seus pedidos e finalizar compras com mais agilidade, confirme seu endereço de e-mail clicando no botão abaixo:
                            </p>

                            <!-- CTA Button -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:28px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $url }}"
                                           style="display:inline-block; background-color:#7A1F3D; color:#FFFFFF; text-decoration:none; font-size:14px; font-weight:700; padding:14px 32px; border-radius:8px; letter-spacing:0.3px;">
                                            Confirmar Meu E-mail
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px 0; font-size:12px; line-height:1.6; color:#6B5F5A;">
                                Este link de confirmação é válido por <strong>60 minutos</strong>. Se você não criou uma conta na KN Cosméticos, pode ignorar este e-mail com segurança.
                            </p>

                            <div style="margin-top:24px; padding-top:18px; border-top:1px solid #E6DED6; font-size:11px; line-height:1.5; color:#8C7F78; word-break:break-all;">
                                Se o botão não funcionar, copie e cole o link abaixo no seu navegador:<br>
                                <a href="{{ $url }}" style="color:#7A1F3D; text-decoration:underline;">{{ $url }}</a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="background-color:#F7F3EE; padding:18px 32px; border-top:1px solid #E6DED6; font-size:11px; color:#6B5F5A; line-height:1.6;">
                            <div>Este é um e-mail automático, por favor não responda a esta mensagem.</div>
                            <div style="margin-top:4px;">© {{ date('Y') }} KN Cosméticos • Todos os direitos reservados.</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
