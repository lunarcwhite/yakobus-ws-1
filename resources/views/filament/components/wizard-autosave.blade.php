<div x-data x-init="$watch('step', () => {
        console.log('Step changed! Dispatching save event to Livewire...');
        $dispatch('save-wizard-draft');
    })"></div>
