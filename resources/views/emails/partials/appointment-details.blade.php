<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e5eaf0; border-radius:12px; overflow:hidden;">
    <tr>
        <td style="width:36%; padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Service</td>
        <td style="padding:12px 15px; color:#172033; font-weight:600;">{{ $details['serviceName'] }}</td>
    </tr>
    <tr>
        <td style="padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Requested date</td>
        <td style="padding:12px 15px; color:#172033;">{{ $details['appointmentDate'] ?: 'To be arranged' }}</td>
    </tr>
    @if(!empty($details['packages']))
        <tr>
            <td style="padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Selected packages</td>
            <td style="padding:12px 15px; color:#172033;">
                @foreach($details['packages'] as $package)
                    {{ $package }}@if(!$loop->last), @endif
                @endforeach
            </td>
        </tr>
    @endif
    @if($details['vehicleYear'] || $details['vehicleMake'] || $details['vehicleModel'])
        <tr>
            <td style="padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Vehicle provided</td>
            <td style="padding:12px 15px; color:#172033;">
                {{ collect([$details['vehicleYear'], $details['vehicleMake'], $details['vehicleModel']])->filter()->implode(' ') }}
            </td>
        </tr>
    @endif
</table>

@if($details['comments'])
    <h2 style="margin:23px 0 9px; color:#15345b; font-size:16px;">Additional notes</h2>
    <div style="padding:16px 18px; border-left:3px solid #2c8a9e; border-radius:0 10px 10px 0; background-color:#f3f8fa; color:#334155; white-space:pre-wrap;">{{ $details['comments'] }}</div>
@endif
