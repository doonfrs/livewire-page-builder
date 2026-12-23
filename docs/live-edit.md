# Live Edit

Live edit lets a permitted user change a block's content **from the live page**, without opening the
builder. When it is switched on, every block that opts in shows a small pencil button - the live
edit gear - at its top-left corner, physically left in both directions, so a block only has to
keep one corner clear. Clicking it opens a bottom sheet with the block's live-editable
properties, rendered with the same widgets the builder's property panel uses. Saving writes
into `builder_pages.components` and reloads the page.

It is deliberately narrow. Live edit cannot add, remove or move blocks, it cannot touch row
properties, and it never shows a block's full property list - only the handful of names the block
itself declares, which may include a few shared style properties when the block decides they
belong next to its content. It is a content touch-up tool for the people who already have editor
access, not a second builder.

Editing is live: every change is painted onto the page as you make it, Cancel puts the page back
the way it was, and Save writes the values you are already looking at. Nothing reaches the database
until Save.

---

## 1. Declaring what a block exposes

Override `getPageBuilderLiveEditProperties()` on your block. Returning an empty array - the default -
means the block is not live editable and no gear is drawn for it.

The simplest form is a list of property names, resolved against the block's own properties, so
nothing is duplicated and nothing can drift:

```php
use Trinavo\LivewirePageBuilder\Support\Block;

class HeroBlock extends Block
{
    public $title = 'Welcome';
    public $image = null;
    public $internalNote = null;

    public function getPageBuilderProperties(): array
    {
        return [
            new SimpleTextProperty('title', __('Title')),
            new ImageProperty('image', __('Image')),
            new TextProperty('internalNote', __('Internal note')),
        ];
    }

    public function getPageBuilderLiveEditProperties(): array
    {
        return ['title', 'image'];
    }
}
```

You can also return `BlockProperty` objects, exactly like `getPageBuilderProperties()`, when a
property should look different on the live page than it does in the builder:

```php
public function getPageBuilderLiveEditProperties(): array
{
    return [
        new SimpleTextProperty('title', __('Headline')),
        'image',
    ];
}
```

Names that do not resolve to a property are dropped rather than raising an error, so renaming a
property degrades to "that field disappears from the sheet" instead of breaking every page.

Tabs and sections work the same way as in the builder: the sheet shows the same Content, Style and
Advanced tabs (only those its fields fill, and no tab bar for one). Inside a tab every section is
open under a plain heading; nothing folds. Past eight fields it has a search box.

On screens 640px and wider the owner can drag the sheet by its header to watch the block beside it;
the page behind is not dimmed while it floats. Double-click the header (or its dock button) to put
it back at the bottom. The position is remembered in the browser (`pb-sheet-pos`). Phones keep it
docked.

### What can be written

Only the names this method declares. Everything else - other block properties, the shared style
properties, `editMode`, `blockPageName` - is rejected server side even if the browser asks for it.
A `ResponsiveSpacingProperty` expands to its 12 generated per-device keys, as it does everywhere
else in the package.

### What ships live editable

The package's own `RichText` and `SimpleText` blocks declare their content plus text align, text
colour and the three font sizes, with the content first. So turning live edit on puts a gear on
every paragraph in the theme without the host declaring anything, and the rich text one opens a
Quill editor right there on the page.

Note that this is also what the raw-HTML warning in §5 is about: a `richtext` value is rendered
unescaped, and `RichText` is now reachable from the public page by anyone your `enableLiveEdit()`
closure lets through.

The other core blocks - `Spacer`, `ImageBlock`, `IconBlock` - stay opted out.

### Fields that need room

The sheet is capped short so the page being edited stays visible behind it. A property whose
widget cannot work in that space says so, and the sheet opens tall for as long as that field is
on it:

```php
class RichTextProperty extends BlockProperty
{
    public function needsRoom(): bool
    {
        return true;
    }
}
```

It is a property-level decision, not a block-level one, so every block using that property gets
it without repeating itself. `RichTextProperty` is the only built-in that returns `true`; a
`CustomProperty` subclass carrying an editor of its own should do the same. Nothing about the
builder's property panel changes - it has a full sidebar either way.

---

## 2. Turning it on

Live edit is off until the host application enables it, from a service provider, so the decision can
be made per request:

```php
use Illuminate\Support\Facades\Auth;
use Trinavo\LivewirePageBuilder\Services\PageBuilderUIService;

public function boot(): void
{
    app(PageBuilderUIService::class)
        ->enableLiveEdit(fn () => Auth::user()?->can('edit-pages'));
}
```

The closure is resolved on **every** check, never memoised, so a permission change takes effect
immediately and one user's answer is never reused for another.

It also receives the page key and theme id being edited, if you want to scope permission per page -
useful because an embedded header or footer block belongs to its *own* page:

```php
->enableLiveEdit(fn ($pageKey, $themeId) => Auth::user()?->can('edit-page', $pageKey));
```

A zero-argument closure keeps working; the extra arguments are simply ignored.

`enableLiveEdit(true)` / `enableLiveEdit(false)` also work when a static decision is enough.

### Putting the gears behind your own switch

If your app already has an "edit mode" toggle, give the package the Alpine expression to show the
gear behind, and both kinds of affordance appear and disappear together:

```php
app(PageBuilderUIService::class)
    ->enableLiveEdit(fn () => Auth::user()?->can('edit-pages'))
    ->setLiveEditToggleExpression('$store.adminEdit?.on');
```

Leave it unset and the gear is visible whenever live edit is enabled.

---

## 3. Where the gear appears

Anywhere a block is rendered outside edit mode:

- blocks in a page's top-level rows,
- blocks nested inside a `row-block`, at any depth,
- blocks inside an embedded page block (the header/footer pattern) - those save back into their own
  `BuilderPage`, not the page you are looking at.

The gear is drawn in the block's wrapper, not inside the block, so a lazy-loaded block still shows
its gear while its placeholder is on screen. The wrapper gains `relative` for the gear to anchor to,
unless the block already positions itself.

The builder's own canvas never shows live edit gears - it has the property panel.

### When the wrapper's corner is the wrong place

That wrapper spans the whole row. A block that centres its content inside it - a header with a
max-width bar, a centred menu row - ends up with its gear far out in the gutter, or sitting on top
of whatever the block does put in that corner. No fixed corner fixes every case: only the block
knows where its own content is.

So a block can take the gear over:

```php
public function drawsOwnLiveEditGear(): bool
{
    return true;
}
```

It is then handed its context in `$liveEditContext` and draws the gear wherever it belongs:

```blade
<x-page-builder::live-edit-gear :ctx="$liveEditContext" :floating="false" />
```

`:floating="false"` makes the button an ordinary inline element instead of absolutely positioning it
over the wrapper's corner. The wrapper draws none, so there is never a second one, and with live edit
off `$liveEditContext` is null and the component renders nothing.

One trade-off: the gear now lives inside the component, so a lazy-loaded block has no gear while its
placeholder is on screen. Worth it for a block that always renders eagerly.

### Blocks that render nothing

A block can have nothing to show right now: a currency menu on a store with one currency, a link
list with no links. Its gear would then float over blank space. The block says so, and only the
block knows why:

```php
public function hasVisibleContent(): bool
{
    return $this->currencies->count() > 1;
}
```

It is read after `render()`, so state built there is available. When it returns false the root of
the block is stamped `data-pb-hidden`, and every gear tied to the block hides: the wrapper's, one
the block draws itself, and any host control inside the block that carries `data-pb-edit-gear`.
That is the attribute to put on your own edit buttons if they should go with the block.

It is evaluated again on every Livewire update, so the gear comes back the moment the block has
something to show. The default is true, so a block that does not override it keeps its gear.

---

## 4. How preview works, and where it stops

Each block on the page is its own Livewire component. When you change a property, the sheet tells
the browser which block to find and what to set on it; Livewire re-renders that one block and
nothing else on the page moves. Cancel replays the original values the same way.

Two limits follow from that, and both are handled rather than hidden:

**A block that derives state in `mount()`.** Livewire runs `mount()` once, so a block that copies
properties into other state there will re-render from the stale copy. This is ordinary Livewire, and
the fix is the ordinary one: add an `updated()` (or `updatedFoo()`) hook that re-derives, and preview
works. Blocks whose `render()` reads their properties directly - which is most of them - need
nothing.

```php
public function updatedTitle(): void
{
    $this->slug = Str::slug($this->title);
}
```

**Properties drawn on the wrapper.** Width, padding, colours and the rest of the shared style
properties are rendered by the parent row onto the wrapper around the block, which preview cannot
reach. If a block declares one of them live editable, saving it reloads the page once so the wrapper
is right, restoring your scroll position. Content-only edits never reload.

**Virtual properties.** A `CustomProperty` whose name is not a real property on the block - the usual
case, where the widget writes somewhere else entirely - is saved but never pushed at the block,
since setting a property that does not exist would just error.

---

## 5. Things to know before enabling it in production

**Live edit access is editor access.** A `richtext` property stores raw HTML which is rendered
unescaped, so anyone who can live edit a rich text block can inject markup into the page. Grant it to
the same people you would give the builder to.

**Do not serve cached HTML rendered with live edit on.** [Performance](performance-optimization.md)
suggests caching the rendered page; if that cache is filled by a request from a permitted user, the
gear markup is served to everyone. Bypass or vary the cache for live-edit-authorised users, and keep
busting it on `BuilderPageSaved` - which a live edit save fires, exactly like a builder save.

**Rich text needs Quill.** The rich text widget ships Quill via Livewire's `@assets`, so it loads on
the public page on demand. If you published `resources/views/vendor/page-builder/layouts/app.blade.php`
from an older version, remove the four `quill@2.0.3` CDN tags from it or Quill will load twice in the
builder.

**Concurrent saves.** Like the builder's own save, a live edit save rewrites the whole `components`
column. Two people editing the same page at the same moment can overwrite each other.

**Leaving the sheet.** The backdrop does not dismiss it. Edits are already live on the page behind
it, so losing them to a stray click would be expensive; leaving is a deliberate choice between
Cancel and Save. Escape is the keyboard spelling of Cancel and reverts the same way.

**The phone's back button.** The sheet and the windows of the builder carry an optional Alpine
directive, `x-back-layer="{ open, close }"`: whether the window is open, and what closes it. The
package does not ship it, and without one the attribute does nothing. A host that wants Back to close
the top window instead of leaving the page registers a directive of that name: while `open` is true
it holds a history entry, and on `popstate` it calls `close`.

---

## 6. Custom property widgets

`CustomProperty` widgets work in the sheet as they do in the panel. They keep dispatching the global
`updateBlockProperty` event, which the sheet also listens for.

The built-in widgets address their dispatch at the sheet instead, via a `$updateTarget` property, so
that rows elsewhere on the page are not pulled into every keystroke. If your custom widget is used on
pages with many nested rows, add the same property and pass it through:

```php
use Trinavo\LivewirePageBuilder\Support\Concerns\DispatchesBlockPropertyUpdate;

class MyPropertyWidget extends Component
{
    use DispatchesBlockPropertyUpdate;   // adds public ?string $updateTarget

    public $propertyName;
    public $rowId;
    public $blockId;

    public function updateValue($value): void
    {
        $this->dispatchBlockPropertyUpdate($this->propertyName, $value);
    }
}
```
