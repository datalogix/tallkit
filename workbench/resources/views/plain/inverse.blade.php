<tk:html :styles="['/workbench.css']">
    <main class="grid max-w-4xl gap-4 p-6 sm:grid-cols-2">
        <tk:card
            id="t-card"
            color="inverse"
            title="Inverse card"
            subtitle="Subtitle text"
            separator
        >
            Body text with a <tk:link href="#">link</tk:link> and <tk:badge>badge</tk:badge>.
            <x-slot:actions>
                <tk:button
                    size="sm"
                    variant="ghost"
                    icon="mdi:dots-vertical"
                    aria-label="More"
                />
            </x-slot:actions>
            <x-slot:footer>
                <div class="flex gap-2 p-4">
                    <tk:button size="sm">Cancel</tk:button><tk:button
                        size="sm"
                        variant="primary"
                    >Save</tk:button>
                </div>
            </x-slot:footer>
        </tk:card>
        <tk:card
            color="inverse"
            variant="soft"
            title="Inverse soft card"
        >A soft one.</tk:card>
        <tk:card
            color="accent"
            title="Accent card"
        >An accent one.</tk:card>
        <tk:card
            color="inverse"
            variant="outline"
            title="Inverse outline"
        >Outline.</tk:card>
        <tk:alert
            id="t-alert"
            color="inverse"
            title="Inverse alert"
            message="A message with details."
            closable
        />
        <tk:alert
            color="inverse"
            border
            title="Inverse alert, border"
            message="With border."
            progress
            duration="0"
        />
        <tk:alert
            color="inverse"
            variant="subtle"
            title="Inverse subtle"
            message="Subtle stays neutral."
        />
        <tk:alert
            color="accent"
            title="Accent alert"
            message="Accent."
        />
        <tk:status
            id="t-status"
            color="inverse"
            value="1,234"
            title="Visitors"
            trend="+12%"
            icon="mdi:account"
        />
        <tk:status
            color="inverse"
            href="#"
            value="56"
            title="Linked"
            trend="-3%"
        />
    </main>
</tk:html>
