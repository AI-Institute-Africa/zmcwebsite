<div class="pr-rich-editor" data-pr-rich-editor @if(!empty($maxImages)) data-max-images="{{ (int) $maxImages }}" data-total-images="{{ (int) ($totalImages ?? $maxImages) }}" @endif>
    <label class="form-label fw-semibold small" for="{{ $id }}">{{ $label }}@if(!empty($required)) <span class="text-danger">*</span>@endif</label>
    <div class="d-flex flex-wrap align-items-center gap-1 p-2 border rounded-top bg-light" role="toolbar" aria-label="{{ $label }} formatting">
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="bold" title="Bold"><i class="ri-bold"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="italic" title="Italic"><i class="ri-italic"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="underline" title="Underline"><i class="ri-underline"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="justifyLeft" title="Align left"><i class="ri-align-left"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="justifyCenter" title="Align center"><i class="ri-align-center"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="justifyRight" title="Align right"><i class="ri-align-right"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-command="justifyFull" title="Justify"><i class="ri-align-justify"></i></button>
        <button type="button" class="btn btn-sm btn-light border" data-editor-image data-upload-url="{{ route('staff.pr.images.upload') }}" data-csrf="{{ csrf_token() }}" title="Insert image{{ !empty($maxImages) ? ' (up to ' . (int) $maxImages . ' in the text)' : '' }}"><i class="ri-image-add-line"></i></button>
        <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" data-editor-image-input>
        <select class="form-select form-select-sm w-auto" data-editor-select="fontName" aria-label="Font family">
            <option value="Arial">Arial</option><option value="Georgia">Georgia</option><option value="Times New Roman">Times New Roman</option><option value="Verdana">Verdana</option>
        </select>
        <select class="form-select form-select-sm w-auto" data-editor-select="fontSize" aria-label="Font size">
            <option value="2">Small</option><option value="3" selected>Normal</option><option value="4">Large</option><option value="5">Extra large</option><option value="6">Heading</option>
        </select>
        <label class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1 mb-0" title="Text color">
            <i class="ri-font-color"></i><input type="color" data-editor-color aria-label="Text color" value="#1e293b" style="width:24px;height:20px;padding:0;border:0;background:transparent;">
        </label>
    </div>
    <div class="d-none flex-wrap align-items-center gap-1 px-2 py-1 border border-top-0 bg-white small" data-editor-image-tools role="toolbar" aria-label="Picture position and size">
        <span class="text-muted me-1"><i class="ri-image-line"></i> Selected picture:</span>
        <button type="button" class="btn btn-sm btn-light border" data-img-align="left" title="Picture on the left, text wraps around it"><i class="ri-layout-left-2-line"></i> Left</button>
        <button type="button" class="btn btn-sm btn-light border" data-img-align="center" title="Picture centred on its own line"><i class="ri-align-center"></i> Centre</button>
        <button type="button" class="btn btn-sm btn-light border" data-img-align="right" title="Picture on the right, text wraps around it"><i class="ri-layout-right-2-line"></i> Right</button>
        <span class="vr mx-1"></span>
        <button type="button" class="btn btn-sm btn-light border" data-img-size="s" title="Small (30% of the width)">Small</button>
        <button type="button" class="btn btn-sm btn-light border" data-img-size="m" title="Medium (50% of the width)">Medium</button>
        <button type="button" class="btn btn-sm btn-light border" data-img-size="l" title="Large (75% of the width)">Large</button>
        <button type="button" class="btn btn-sm btn-light border" data-img-size="full" title="Full width">Full</button>
        <span class="vr mx-1"></span>
        <button type="button" class="btn btn-sm btn-light border" data-img-action="alt" title="Describe the picture for screen readers"><i class="ri-text"></i> Alt text</button>
        <button type="button" class="btn btn-sm btn-outline-danger" data-img-action="remove" title="Remove this picture from the text"><i class="ri-delete-bin-line"></i> Delete</button>
    </div>
    <div id="{{ $id }}" class="form-control rounded-top-0 pr-rich-content" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $label }} editor" data-editor-content style="min-height:150px;overflow-y:auto;">{!! \App\Support\NewsBodySanitizer::clean($value ?? '') !!}</div>
    <div class="form-text">Tip: click a picture in the text to move it left or right, centre it, or resize it.</div>
    @if(!empty($maxImages))
        <div class="form-text" data-editor-image-count>Pictures: 0 in the text (up to {{ (int) $maxImages }}), {{ (int) ($totalImages ?? $maxImages) }} in total with attached pictures</div>
    @endif
    <textarea name="{{ $name }}" class="d-none" data-editor-output @if(!empty($required)) required @endif>{{ $value ?? '' }}</textarea>
</div>
