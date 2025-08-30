import { NgModule } from '@angular/core';
import { EllipsisPipe } from '../../../_pipes/ellipsis.pipe';
import { StrictCapitalizePipe } from '../../../_pipes/trict-capitalize.pipe';

@NgModule({
    declarations: [EllipsisPipe,StrictCapitalizePipe],
    exports: [EllipsisPipe,StrictCapitalizePipe]
})
export class SharedModule { }