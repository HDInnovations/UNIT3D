<input type="hidden" name="_captcha" value="{{ $token }}" />
<div aria-hidden="true" style="position: fixed; transform: translateX(-10000px)">
    <label for="{{ $mustBeEmptyField }}">Leave empty</label>
    <input id="{{ $mustBeEmptyField }}" type="text" name="{{ $mustBeEmptyField }}" value="" tabindex="-1" autocomplete="off" />
</div>
<input type="hidden" name="{{ $random }}" value="{{ $ts }}" />
