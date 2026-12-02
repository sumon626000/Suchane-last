<section class="panel portal-stack" id="ebt-documents">
    <h2 class="panel-heading" data-i18n="ebt.uploads">{{ __('ebt.uploads') }}</h2>
    <p data-i18n="ebt.paper_identity">{{ __('ebt.paper_identity') }}</p>
    <div class="ebt-documents">
        @foreach ($policy->slots() as $kind => $slot)
            @php
                $document = $documents->get($kind);
                $isImage = $document && str_starts_with($document->media_type, 'image/');
                $savedUrl = $document ? route('account.ebt.documents.show', [$draft->id, $document->id]) : null;
                $visible = in_array($kind, $policy->requiredKinds($data), true);
            @endphp
            <article class="item-card portal-stack ebt-upload-card" data-ebt-field="documents.{{ $kind }}" data-ebt-condition="{{ $slot['condition'] }}" @if (! $visible) hidden @endif>
                <h3 data-i18n="ebt.doc_{{ $kind }}">{{ __('ebt.doc_'.$kind) }}</h3>
                @if ($slot['width'] !== null)
                    <x-localized-copy class="metadata"
                        :bn="__('ebt.file_dimensions_help', ['width' => App\Support\LocalizedValues::digits($slot['width'], App\Support\SiteLanguage::Bangla), 'height' => App\Support\LocalizedValues::digits($slot['height'], App\Support\SiteLanguage::Bangla)], 'bn')"
                        :en="__('ebt.file_dimensions_help', ['width' => $slot['width'], 'height' => $slot['height']], 'en')" />
                    <p class="metadata" data-i18n="ebt.file_image_help">{{ __('ebt.file_image_help') }}</p>
                @else
                    <p class="metadata" data-i18n="ebt.file_document_help">{{ __('ebt.file_document_help') }}</p>
                @endif
                @if ($kind === 'education')
                    <p class="metadata" data-i18n="ebt.paper_education">{{ __('ebt.paper_education') }}</p>
                @elseif ($kind === 'passport')
                    <p class="metadata" data-i18n="ebt.paper_passport">{{ __('ebt.paper_passport') }}</p>
                @elseif ($kind === 'citizenship')
                    <p class="metadata" data-i18n="ebt.paper_citizenship">{{ __('ebt.paper_citizenship') }}</p>
                @endif
                <div class="ebt-stored" data-ebt-stored @unless ($document) hidden @endunless>
                    <img data-ebt-stored-image @if ($isImage) src="{{ $savedUrl }}" @else hidden @endif
                        alt="{{ __('ebt.doc_'.$kind) }}" data-i18n-alt="ebt.doc_{{ $kind }}">
                    <a class="text-link" data-ebt-stored-link @if ($document) href="{{ $savedUrl }}" @endif target="_blank" rel="noopener" data-i18n="ebt.saved_file">{{ __('ebt.saved_file') }}</a>
                </div>
                <form class="form-grid ebt-upload-form" method="post" enctype="multipart/form-data"
                    action="{{ route('account.ebt.documents.store', [$draft->id, $kind]) }}" data-ebt-upload>
                    @csrf
                    <label class="full-width">
                        <span data-i18n="ebt.file_choice">{{ __('ebt.file_choice') }}</span>
                        <input type="file" name="file" accept="{{ $slot['width'] ? 'image/jpeg,image/png,image/webp' : 'image/jpeg,image/png,image/webp,application/pdf' }}" required>
                    </label>
                    <small class="full-width metadata" data-ebt-source-size hidden></small>
                    @if ($slot['width'] !== null)
                        <details class="ebt-crop full-width" data-ebt-crop hidden>
                            <summary data-i18n="ebt.crop">{{ __('ebt.crop') }}</summary>
                            <p data-i18n="ebt.crop_help">{{ __('ebt.crop_help') }}</p>
                            <canvas width="{{ $slot['width'] }}" height="{{ $slot['height'] }}" data-ebt-canvas
                                role="img" aria-label="{{ __('ebt.local_preview') }}" data-i18n-aria-label="ebt.local_preview"></canvas>
                            @foreach (['zoom' => [100, 250, 100], 'horizontal' => [0, 100, 50], 'vertical' => [0, 100, 50]] as $control => [$min, $max, $value])
                                <label>
                                    <span data-i18n="ebt.{{ $control }}">{{ __('ebt.'.$control) }}</span>
                                    <input type="range" min="{{ $min }}" max="{{ $max }}" value="{{ $value }}" data-ebt-range="{{ $control }}">
                                </label>
                            @endforeach
                            <button class="portal-action" type="button" data-ebt-crop-submit data-i18n="ebt.crop_upload">{{ __('ebt.crop_upload') }}</button>
                        </details>
                    @else
                        <canvas class="ebt-local-preview full-width" data-ebt-image-preview hidden role="img"
                            aria-label="{{ __('ebt.local_preview') }}" data-i18n-aria-label="ebt.local_preview"></canvas>
                    @endif
                    <button class="portal-action" type="submit" data-upload-button data-i18n="ebt.{{ $document ? 'replace' : 'upload' }}">{{ __('ebt.'.($document ? 'replace' : 'upload')) }}</button>
                    <p class="full-width" data-ebt-upload-message role="status" hidden></p>
                    <small class="field-error full-width" data-field-error hidden></small>
                </form>
            </article>
        @endforeach
    </div>
</section>
