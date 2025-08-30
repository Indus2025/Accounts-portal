import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CashadvrequestComponent } from './cashadvrequest.component';

describe('CashadvrequestComponent', () => {
  let component: CashadvrequestComponent;
  let fixture: ComponentFixture<CashadvrequestComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ CashadvrequestComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(CashadvrequestComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
