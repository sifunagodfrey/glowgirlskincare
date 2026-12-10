@if (!empty($specifications))
    <div class="mt-6 overflow-x-auto rounded-lg border border-border">
        <table class="w-full border-collapse text-left text-sm text-text">
            <caption class="bg-background px-4 py-3 text-left text-base font-semibold">Specifications</caption>
            <tbody>
                @foreach ($specifications as $specification)
                    <tr class="border-t border-border">
                        <th scope="row" class="w-1/3 break-words px-4 py-3 align-top font-semibold">{{ $specification['name'] }}</th>
                        <td class="break-words px-4 py-3 align-top">{{ $specification['value'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
