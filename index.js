{let e=(e,t)=>t===`dialog`&&e!==`-`?{...e,info:null}:e,t={inject:{modelDialog:{default:null},modelDrawer:{default:null}},data(){return{isSaving:!1}},methods:{afterChange(){let e=this.modelDialog??this.modelDrawer;return e?this.$events.emit(`model.update`,{path:e.api}):this.$panel.view.reload()},async beforeChange(){if(this.modelDialog)return;if(this.modelDrawer)return this.modelDrawer.flush();let e=this.$panel.content;this.$panel.view.props.versions&&e.hasDiff()===!0&&await e.update()},async loadOptions(t,n,r){try{n((await this.$api.get(t)).map(t=>e(t,r)))}catch(e){this.$panel.error(e)}},async openDialog(e,t=!1){try{await this.beforeChange(),await this.$panel.dialog.open(`${e}/change`,{on:{success:async()=>{this.$panel.dialog.close(),await this.afterChange(),t===!1&&this.$panel.notification.success(this.$t(`saved`))}}})}catch(e){this.$panel.error(e)}},async saveValue(e,t,n=!1){if(this.isSaving!==!0&&t.current!==!0){this.isSaving=!0;try{await this.beforeChange(),await this.patchValue(e,t.value,n),await this.afterChange(),n===!1&&this.$panel.notification.success(this.$t(`saved`))}catch(e){this.$panel.error(e)}finally{this.isSaving=!1}}},async patchValue(e,t,n){try{await this.$api.patch(e,{value:t},{silent:n})}catch(e){if(n===!1)throw e;this.$panel.error(e,!1)}}}},n=e=>e?e.replace(/(-icon)?$/,`-icon`):void 0,r=(t,n,r)=>t.map(t=>({...e(t,r),current:String(t.value)===String(n??``)})),i={inheritAttrs:!1,props:{align:{type:String,default:`start`},button:{type:Object,default:()=>({})},open:{type:String,default:`dropdown`},options:[Array,Function]},emits:[`open`,`select`],methods:{focus(){this.$refs.button.focus()},itemProps(e){return{current:e.current===!0,disabled:e.disabled===!0,icon:e.icon??void 0,theme:n(e.theme)}},onClick(){this.open===`dialog`?this.$emit(`open`):this.$refs.dropdown.toggle()},onSelect(e){e.disabled!==!0&&this.$emit(`select`,e)}},template:`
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
		`},a={extends:`k-select-field`,mixins:[t],props:{button:Object,icon:{type:String,default:void 0},open:String,silent:Boolean,theme:String},computed:{buttonProps(){if(this.button){let{disabled:e,icon:t,text:n,theme:r,title:i}=this.button;return{disabled:e||this.isSaving,icon:t,text:n,theme:r,title:i}}let e=this.options.find(e=>String(e.value)===String(this.value??``));return{disabled:this.disabled,icon:e?.icon??this.icon,text:e?.text??(this.value||this.placeholder),theme:e?.theme??this.theme}},items(){if(this.button)return e=>this.loadOptions(this.button.endpoint,e);let e=r(this.options,this.value,this.open);return this.required===!0?e:[{value:``,text:this.placeholder,current:!this.value},`-`,...e]}},methods:{focus(){this.$refs.input.focus()},onSelect(e){if(this.button)return this.saveValue(this.button.endpoint,e,this.silent);this.$emit(`input`,e.value)}},template:`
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
		`},o={mixins:[t],inheritAttrs:!1,props:{disabled:Boolean,endpoint:String,icon:String,open:String,responsive:[Boolean,String],silent:Boolean,text:String,theme:String,title:String},computed:{button(){return{disabled:this.disabled||this.isSaving,icon:this.icon,responsive:this.responsive,text:this.text,theme:this.theme,title:this.title}},opens(){return this.modelDialog?`dropdown`:this.open}},template:`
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
		`},s={mixins:[t],inheritAttrs:!1,props:{column:{type:Object,default:()=>({})},disabled:Boolean,field:{type:Object,default:()=>({})},row:{type:Object,default:()=>({})},value:[Object,String,Number]},emits:[`input`],computed:{button(){let e=this.isList?this.listButton:this.rowButton;return this.hasText===!0?e:{...e,icon:e.icon??`circle`,size:`md`,text:void 0,theme:n(e.theme??`passive`),title:e.title??e.text,variant:void 0}},hasText(){return this.column.text!==!1},isList(){return this.value!==null&&typeof this.value==`object`},items(){let{open:e,options:t}=this.field;return r(Array.isArray(t)?t:[],this.value,e)},listButton(){let{disabled:e,icon:t,text:n,theme:r,title:i}=this.value;return{disabled:e||this.isSaving,icon:t,text:n,theme:r,title:i}},rowButton(){let e=this.items.find(e=>e.current);return{disabled:this.disabled||this.field.disabled===!0,icon:e?.icon??this.field.icon,text:e?.text??this.value,theme:e?.theme??this.field.theme}}},methods:{afterChange(){return this.$events.emit(`model.update`,{path:this.row.link})},beforeChange(){},onSelect(e){if(this.isList===!1)this.$emit(`input`,e.value);else return this.saveValue(this.value.endpoint,e,this.value.silent)}},template:`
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
		`};window.panel.plugin(`grommasdietz/state-field`,{components:{"k-state-button":i,"k-state-field":a,"k-state-field-button":o,"k-state-field-preview":s}})}