import { ComponentFixture, TestBed } from '@angular/core/testing';

import { InternalsharingmainComponent } from './internalsharingmain.component';

describe('InternalsharingmainComponent', () => {
  let component: InternalsharingmainComponent;
  let fixture: ComponentFixture<InternalsharingmainComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ InternalsharingmainComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(InternalsharingmainComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
