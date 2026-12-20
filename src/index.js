import "./index.css";

/**
 * The Panel part of the state field. One button, `k-state-button`,
 * shows up in three places:
 *
 * - `k-state-field` in a form, where it changes the form value
 * - `k-state-field-button` in the header of a view
 * - `k-state-field-preview` in the cells of a table
 *
 * Outside of a form, the button saves through the API of the field. It
 * either opens a dropdown, which loads the options and saves with one
 * click, or the dialog of the field, for `open: dialog`.
 */
(() => {
	/**
	 * With `open: dialog`, `info` is a description, which is too long
	 * for a dropdown. `item` can also be the separator `-`.
	 */
	const withInfo = (item, open) =>
		open === "dialog" && item !== "-" ? { ...item, info: null } : item;

	/**
	 * Changes the saved value of a field outside of a form.
	 * `endpoint` is the path of the field in the API and for its dialog.
	 */
	const changesValue = {
		inject: {
			// the dialog of kirby-model-dialog, which keeps its input
			modelDialog: {
				default: null
			},
			// the drawer of kirby-model-drawer, which keeps its own content
			modelDrawer: {
				default: null
			}
		},
		data() {
			return {
				isSaving: false
			};
		},
		methods: {
			/**
			 * Loads the model again, as its other
			 * fields and buttons can depend on the value
			 */
			afterChange() {
				const model = this.modelDialog ?? this.modelDrawer;

				if (model) {
					return this.$events.emit("model.update", { path: model.api });
				}

				return this.$panel.view.reload();
			},
			/**
			 * Writes pending input, which loading the model again would drop
			 */
			async beforeChange() {
				if (this.modelDialog) {
					return;
				}

				if (this.modelDrawer) {
					return this.modelDrawer.flush();
				}

				const content = this.$panel.content;

				if (this.$panel.view.props.versions && content.hasDiff() === true) {
					await content.update();
				}
			},
			/**
			 * Options callback of `k-dropdown`
			 */
			async loadOptions(endpoint, ready, open) {
				try {
					const items = await this.$api.get(endpoint);

					ready(items.map((item) => withInfo(item, open)));
				} catch (error) {
					this.$panel.error(error);
				}
			},
			/**
			 * The dialog of the field. By default, a dialog reloads
			 * the view and so closes a drawer, this one does not.
			 */
			async openDialog(endpoint, silent = false) {
				try {
					await this.beforeChange();
					await this.$panel.dialog.open(`${endpoint}/change`, {
						on: {
							success: async () => {
								this.$panel.dialog.close();
								await this.afterChange();

								if (silent === false) {
									this.$panel.notification.success(this.$t("saved"));
								}
							}
						}
					});
				} catch (error) {
					this.$panel.error(error);
				}
			},
			async saveValue(endpoint, item, silent = false) {
				if (this.isSaving === true || item.current === true) {
					return;
				}

				this.isSaving = true;

				try {
					// an error here is about other input, so it always shows
					await this.beforeChange();
					await this.patchValue(endpoint, item.value, silent);
					await this.afterChange();

					if (silent === false) {
						this.$panel.notification.success(this.$t("saved"));
					}
				} catch (error) {
					this.$panel.error(error);
				} finally {
					this.isSaving = false;
				}
			},
			/**
			 * With `silent`, a refused value only leads back to the saved one.
			 * A lost connection or session is still up to the Panel.
			 */
			async patchValue(endpoint, value, silent) {
				try {
					await this.$api.patch(endpoint, { value }, { silent });
				} catch (error) {
					if (silent === false) {
						throw error;
					}

					this.$panel.error(error, false);
				}
			}
		}
	};

	/**
	 * Only the icon takes the color of the theme
	 */
	const iconTheme = (theme) =>
		theme ? theme.replace(/(-icon)?$/, "-icon") : undefined;

	/**
	 * Items for a dropdown in a form
	 */
	const formItems = (options, value, open) =>
		options.map((option) => ({
			...withInfo(option, open),
			current: String(option.value) === String(value ?? "")
		}));

	/**
	 * The button, with a dropdown unless it opens a dialog. The dropdown
	 * looks like the language dropdown: the current item has a check mark
	 * and `info` is set at the end.
	 */
	const stateButton = {
		inheritAttrs: false,
		props: {
			/**
			 * Alignment of the dropdown
			 */
			align: {
				type: String,
				default: "start"
			},
			/**
			 * Props of the button
			 */
			button: {
				type: Object,
				default: () => ({})
			},
			/**
			 * `dropdown`, or `dialog` to only emit `open`
			 */
			open: {
				type: String,
				default: "dropdown"
			},
			/**
			 * The options or a callback that loads them
			 */
			options: [Array, Function]
		},
		emits: ["open", "select"],
		methods: {
			focus() {
				this.$refs.button.focus();
			},
			itemProps(item) {
				return {
					current: item.current === true,
					disabled: item.disabled === true,
					icon: item.icon ?? undefined,
					theme: iconTheme(item.theme)
				};
			},
			onClick() {
				if (this.open === "dialog") {
					this.$emit("open");
					return;
				}

				this.$refs.dropdown.toggle();
			},
			onSelect(item) {
				if (item.disabled !== true) {
					this.$emit("select", item);
				}
			}
		},
		template: `
			<div
				:class="['k-state-button', $attrs.class]"
				:style="$attrs.style"
				@click.stop
			>
				<k-button
					ref="button"
					:dropdown="open !== 'dialog'"
					size="sm"
					variant="filled"
					v-bind="button"
					@click="onClick"
				/>
				<k-dropdown
					v-if="open !== 'dialog'"
					ref="dropdown"
					:align-x="align"
					:options="options"
				>
					<template #item="{ item, index }">
						<k-button
							:key="'item-' + index"
							v-bind="itemProps(item)"
							class="k-dropdown-item k-state-button-item"
							@click="onSelect(item)"
						>
							{{ item.text }}
							<span v-if="item.info" class="k-state-button-item-info">
								{{ item.info }}
							</span>
						</k-button>
					</template>
				</k-dropdown>
			</div>
		`
	};

	const field = {
		extends: "k-select-field",
		mixins: [changesValue],
		props: {
			/**
			 * Button for the value of another model, see `parent`
			 */
			button: Object,
			icon: {
				type: String,
				default: undefined
			},
			open: String,
			silent: Boolean,
			theme: String
		},
		computed: {
			buttonProps() {
				if (this.button) {
					const { disabled, icon, text, theme, title } = this.button;

					return {
						disabled: disabled || this.isSaving,
						icon,
						text,
						theme,
						title
					};
				}

				const option = this.options.find(
					(option) => String(option.value) === String(this.value ?? "")
				);

				return {
					disabled: this.disabled,
					icon: option?.icon ?? this.icon,
					text: option?.text ?? (this.value || this.placeholder),
					theme: option?.theme ?? this.theme
				};
			},
			items() {
				if (this.button) {
					return (ready) => this.loadOptions(this.button.endpoint, ready);
				}

				const items = formItems(this.options, this.value, this.open);

				if (this.required === true) {
					return items;
				}

				return [
					{ value: "", text: this.placeholder, current: !this.value },
					"-",
					...items
				];
			}
		},
		methods: {
			focus() {
				this.$refs.input.focus();
			},
			onSelect(item) {
				if (this.button) {
					return this.saveValue(this.button.endpoint, item, this.silent);
				}

				this.$emit("input", item.value);
			}
		},
		template: `
			<k-field
				v-bind="$props"
				:class="['k-state-field', $attrs.class]"
				:input="false"
				:style="$attrs.style"
			>
				<k-state-button
					ref="input"
					:button="buttonProps"
					:open="button?.open"
					:options="items"
					@open="openDialog(button.endpoint, silent)"
					@select="onSelect"
				/>
			</k-field>
		`
	};

	const viewButton = {
		mixins: [changesValue],
		inheritAttrs: false,
		props: {
			disabled: Boolean,
			endpoint: String,
			icon: String,
			open: String,
			responsive: [Boolean, String],
			silent: Boolean,
			text: String,
			theme: String,
			title: String
		},
		computed: {
			button() {
				return {
					disabled: this.disabled || this.isSaving,
					icon: this.icon,
					responsive: this.responsive,
					text: this.text,
					theme: this.theme,
					title: this.title
				};
			},
			/**
			 * A second dialog would take the place of the one around the button
			 */
			opens() {
				return this.modelDialog ? "dropdown" : this.open;
			}
		},
		template: `
			<k-state-button
				:button="button"
				:class="['k-view-button', $attrs.class]"
				:open="opens"
				:options="(ready) => loadOptions(endpoint, ready, open)"
				:style="$attrs.style"
				align="end"
				@open="openDialog(endpoint, silent)"
				@select="(item) => saveValue(endpoint, item, silent)"
			/>
		`
	};

	const preview = {
		mixins: [changesValue],
		inheritAttrs: false,
		props: {
			/**
			 * `text: false` only shows the icon
			 */
			column: {
				type: Object,
				default: () => ({})
			},
			disabled: Boolean,
			field: {
				type: Object,
				default: () => ({})
			},
			row: {
				type: Object,
				default: () => ({})
			},
			/**
			 * The button of the field in lists,
			 * its plain value in all other tables
			 */
			value: [Object, String, Number]
		},
		emits: ["input"],
		computed: {
			button() {
				const button = this.isList ? this.listButton : this.rowButton;

				if (this.hasText === true) {
					return button;
				}

				return {
					...button,
					icon: button.icon ?? "circle",
					size: "md",
					text: undefined,
					// an empty value must not stand out
					theme: iconTheme(button.theme ?? "passive"),
					title: button.title ?? button.text,
					variant: undefined
				};
			},
			hasText() {
				return this.column.text !== false;
			},
			isList() {
				return this.value !== null && typeof this.value === "object";
			},
			items() {
				const { open, options } = this.field;

				return formItems(
					Array.isArray(options) ? options : [],
					this.value,
					open
				);
			},
			listButton() {
				const { disabled, icon, text, theme, title } = this.value;

				return {
					disabled: disabled || this.isSaving,
					icon,
					text,
					theme,
					title
				};
			},
			rowButton() {
				const option = this.items.find((item) => item.current);

				return {
					disabled: this.disabled || this.field.disabled === true,
					icon: option?.icon ?? this.field.icon,
					text: option?.text ?? this.value,
					theme: option?.theme ?? this.field.theme
				};
			}
		},
		methods: {
			/**
			 * Refreshes the lists and an open drawer of the model
			 */
			afterChange() {
				return this.$events.emit("model.update", { path: this.row.link });
			},
			beforeChange() {
				// the view is not loaded again
			},
			onSelect(item) {
				// the row of a structure belongs to the form
				if (this.isList === false) {
					this.$emit("input", item.value);
					return;
				}

				return this.saveValue(this.value.endpoint, item, this.value.silent);
			}
		},
		template: `
			<k-state-button
				v-if="isList || items.length > 0"
				:button="button"
				:class="['k-state-field-preview', { 'k-state-field-icon-preview': !hasText }, $attrs.class]"
				:open="isList ? value.open : undefined"
				:options="isList ? (ready) => loadOptions(value.endpoint, ready) : items"
				:style="$attrs.style"
				@open="openDialog(value.endpoint, value.silent)"
				@select="onSelect"
			/>
			<k-text-field-preview v-else :column="column" :value="value" />
		`
	};

	window.panel.plugin("grommasdietz/field-state", {
		components: {
			"k-state-button": stateButton,
			"k-state-field": field,
			"k-state-field-button": viewButton,
			"k-state-field-preview": preview
		}
	});
})();
