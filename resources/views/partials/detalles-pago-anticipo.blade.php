<div class="form-group w-100">
    <label class="w-100">
        Detalles de pago (obligatorio)
        <input type="text" class="form-control @error('detalles_pago') is-invalid @enderror"
               wire:model.defer="detalles_pago" maxlength="255" required
               placeholder="Indica cómo se debe realizar el pago">
    </label>
    @error('detalles_pago')
        <div class="text-danger text-sm">{{ $message }}</div>
    @enderror
</div>