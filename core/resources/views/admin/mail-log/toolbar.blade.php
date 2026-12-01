<x-dk::button variant="outline" size="sm" icon="send" @click="dk.drawer.open('mail-test')">{{ __('dk::notifications.test_mail.button') }}</x-dk::button>
<x-dk::drawer name="mail-test" :title="__('dk::notifications.test_mail.button')" size="sm" :confirm-dirty="false">
    <form id="dk-mail-test" wire:submit="sendTest" class="space-y-4">
        <p class="text-sm text-gray-500">{{ \Digitalku\Core\Auth\Mail::isConfigured() ? __('dk::notifications.test_mail.help') : __('dk::notifications.test_mail.not_configured') }}</p>
        <x-dk::field :label="__('dk::notifications.mail_log.to')" for="dk-mail-test-to" :error="$errors->first('testEmail')" required>
            <input id="dk-mail-test-to" type="email" wire:model="testEmail" class="dk-input" dir="ltr" autocomplete="email">
        </x-dk::field>
    </form>
    <x-slot:footer>
        <x-dk::button type="submit" form="dk-mail-test" icon="send" wire:loading.attr="disabled" wire:target="sendTest">{{ __('dk::notifications.test_mail.send') }}</x-dk::button>
    </x-slot:footer>
</x-dk::drawer>
