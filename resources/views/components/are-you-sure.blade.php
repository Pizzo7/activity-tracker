{{--
    The one "Are you sure?" window of the app. <x-ask-first> opens it and says what to ask.
    "No" is selected first, so pressing Enter by accident changes nothing.
--}}
<div
    x-data="{ question: '', text: '', yes: '', run: () => {} }"
    x-on:ask-first.window="({ question, text, yes, run } = $event.detail); $flux.modal('are-you-sure').show()"
>
    <flux:modal name="are-you-sure" role="alertdialog" aria-labelledby="are-you-sure-question" aria-describedby="are-you-sure-text" :closable="false" class="w-full max-w-md">
        <div class="space-y-2">
            <flux:heading id="are-you-sure-question" size="lg" class="wrap-break-word" x-text="question" />
            <p id="are-you-sure-text" class="text-sm wrap-break-word text-zinc-600 dark:text-zinc-300" x-text="text"></p>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <flux:button autofocus x-on:click="$flux.modal('are-you-sure').close()">No</flux:button>
            <flux:button variant="primary" x-on:click="$flux.modal('are-you-sure').close(); run()"><span x-text="yes"></span></flux:button>
        </div>
    </flux:modal>
</div>
