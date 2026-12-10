<x-filament-panels::page>
    @vite(['resources/css/visual-page-editor.css', 'resources/js/visual-page-editor.js'])
    <div class="visual-editor" data-visual-editor wire:ignore>
        <script type="application/json" data-editor-data>@json($editor)</script>
        <div class="visual-editor__toolbar">
            <label class="visual-editor__page">
                <span>Sayfa</span>
                <select data-editor-target>
                    @foreach ($targets as $key => $label)
                        <option value="{{ \App\Filament\Pages\VisualPageEditor::getUrl(['sayfa' => $key]) }}" @selected($this->target === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="visual-editor__devices" aria-label="Önizleme boyutu">
                @foreach (\App\Support\VisualSections::DEVICES as $device => $label)
                    <button type="button" data-device="{{ $device }}" aria-pressed="{{ $device === 'desktop' ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="visual-editor__actions">
                <button type="button" data-action="undo" disabled>Geri al</button>
                <button type="button" data-action="redo" disabled>Yinele</button>
                <button type="button" data-action="preview">Önizle</button>
                @if ($editor['canPublish'])
                    <button type="button" class="visual-editor__publish" data-action="publish" disabled>Yayımla</button>
                @endif
            </div>
        </div>

        <div class="visual-editor__workspace">
            <aside class="visual-editor__sections" aria-label="Sayfa bölümleri">
                <div class="visual-editor__panel-title">
                    <h2>Bölümler</h2>
                    <button type="button" data-action="add" aria-label="Yeni bölüm ekle">+ Ekle</button>
                </div>
                <ol data-section-list></ol>
                <details class="visual-editor__history">
                    <summary>Sürümler</summary>
                    <div data-versions></div>
                    <button type="button" data-action="reset">Varsayılan yerleşimi taslağa al</button>
                </details>
            </aside>

            <div class="visual-editor__center">
                <p class="visual-editor__status" data-editor-status role="status" aria-live="polite"></p>
                <div class="visual-editor__stage" data-editor-stage>
                    <div class="visual-editor__surface" data-editor-surface>
                        <iframe data-editor-frame title="Sayfanın görsel önizlemesi"></iframe>
                    </div>
                </div>
            </div>

            <aside class="visual-editor__inspector" aria-label="Bölüm ayarları">
                <div class="visual-editor__panel-title">
                    <h2 data-selected-name>Bölüm ayarları</h2>
                </div>
                <fieldset data-editor-fields>
                    <label data-part-control hidden>
                        <span>Düzenlenecek öğe</span>
                        <select data-editor-part></select>
                    </label>
                    <label class="visual-editor__check" data-section-only>
                        <input type="checkbox" data-field="hidden">
                        <span>Bölümü gizle</span>
                    </label>
                    <label class="visual-editor__check" data-native-control>
                        <input type="checkbox" data-field="replace">
                        <span>Özel içerik kullan</span>
                    </label>

                    <details open>
                        <summary>Boyut ve boşluk</summary>
                        <div class="visual-editor__field-grid">
                            @foreach (\App\Support\VisualSections::NUMERIC_FIELDS as $key => [$label, $min, $max])
                                @continue($key === 'fontSize')
                                <label @if ($key !== 'width' && $key !== 'height') data-section-only @endif>
                                    <span>{{ $label }} (px)</span>
                                    <input type="number" min="{{ $min }}" max="{{ $max }}" step="1" placeholder="Varsayılan" data-style="{{ $key }}">
                                </label>
                            @endforeach
                        </div>
                    </details>

                    <details data-section-only>
                        <summary>Yazı ve arka plan</summary>
                        <div class="visual-editor__field-grid">
                            @php
                                [$label, $min, $max] = \App\Support\VisualSections::NUMERIC_FIELDS['fontSize'];
                            @endphp
                            <label>
                                <span>{{ $label }} (px)</span>
                                <input type="number" min="{{ $min }}" max="{{ $max }}" step="1" placeholder="Varsayılan" data-style="fontSize">
                            </label>
                            <label>
                                <span>Yazı tipi</span>
                                <select data-style="font">
                                    <option value="">Varsayılan</option>
                                    @foreach (\App\Support\VisualSections::FONTS as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                <span>Yazı rengi</span>
                                <input type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#003366" data-style="color">
                            </label>
                            <label>
                                <span>Arka plan rengi</span>
                                <input type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#FFFFFF" data-style="backgroundColor">
                            </label>
                        </div>
                        <label class="visual-editor__file">
                            <span>Arka plan fotoğrafı</span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" data-image="backgroundImage">
                        </label>
                        <button type="button" data-clear-image="backgroundImage" hidden>Arka plan fotoğrafını kaldır</button>
                    </details>

                    <details data-content-controls open>
                        <summary>İçerik</summary>
                        <label>
                            <span>Başlık</span>
                            <input type="text" maxlength="180" data-field="title">
                        </label>
                        <label>
                            <span>Metin</span>
                            <textarea rows="4" maxlength="5000" data-field="text"></textarea>
                        </label>
                        <label class="visual-editor__file">
                            <span>Fotoğraf</span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" data-image="image">
                        </label>
                        <button type="button" data-clear-image="image" hidden>Fotoğrafı kaldır</button>
                        <label>
                            <span>Fotoğraf alternatif metni</span>
                            <input type="text" maxlength="180" data-field="alt">
                        </label>
                        <label>
                            <span>Düğme metni</span>
                            <input type="text" maxlength="80" data-field="buttonLabel">
                        </label>
                        <label>
                            <span>Düğme adresi</span>
                            <input type="text" maxlength="800" placeholder="/iletisim" data-field="buttonHref">
                        </label>
                    </details>

                    <div class="visual-editor__section-actions" data-section-only>
                        <button type="button" data-action="duplicate">Kopyala</button>
                        <button type="button" data-action="remove">Bölümü sil</button>
                    </div>
                </fieldset>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
