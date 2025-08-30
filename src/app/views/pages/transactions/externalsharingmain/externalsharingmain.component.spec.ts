import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ExternalsharingmainComponent } from './externalsharingmain.component';

describe('ExternalsharingmainComponent', () => {
  let component: ExternalsharingmainComponent;
  let fixture: ComponentFixture<ExternalsharingmainComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ExternalsharingmainComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ExternalsharingmainComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
