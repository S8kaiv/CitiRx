@props(['url'])
<tr>
    <td class="header">
        <a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 auto;">
                <tr>
                    <td style="vertical-align: middle; padding-right: 11px;">
                        <img
                            src="{{ asset('brand/standard-light.png') }}"
                            alt="CitiRx"
                            width="42"
                            height="42"
                            style="display: block; border-radius: 12px; border: 0;"
                        >
                    </td>
                    <td style="vertical-align: middle; text-align: left;">
                        <div style="font-size: 21px; font-weight: 800; line-height: 1.1; color: #29243D; letter-spacing: -0.025em;">
                            CitiRx
                        </div>
                        <div style="font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #655F75; margin-top: 2px;">
                            PhLE Adaptive Prep
                        </div>
                    </td>
                </tr>
            </table>
        </a>
    </td>
</tr>
